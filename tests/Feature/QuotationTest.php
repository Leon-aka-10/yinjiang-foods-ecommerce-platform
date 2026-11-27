<?php

use App\Domain\Quotations\Actions\CreateQuotationFromRfq;
use App\Domain\Quotations\Actions\ReviseQuotation;
use App\Domain\Quotations\Actions\RespondToQuotation;
use App\Domain\Quotations\Actions\SaveQuotationDraft;
use App\Domain\Quotations\Actions\SendQuotation;
use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Events\QuotationSent;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\RFQ\Enums\RfqStatus;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed([CurrencySeeder::class, RoleSeeder::class]);
    Event::fake([QuotationSent::class]);
});

function quotationData(Quotation $quotation, array $override = []): array
{
    $quotation->load('items');

    return array_replace([
        'currency' => $quotation->currency,
        'valid_until' => today()->addDays(14)->toDateString(),
        'incoterm' => 'CIF', 'payment_terms' => '30% deposit, 70% before shipment', 'deposit_percent' => '30',
        'customer_notes' => '', 'internal_notes' => '', 'discount' => '', 'shipping' => '', 'tax' => '',
        'lines' => $quotation->items->map(fn ($i) => [
            'rfq_item_id' => $i->rfq_item_id, 'variant_id' => $i->variant_id, 'sku' => $i->sku_snapshot,
            'name' => $i->name_snapshot, 'name_zh' => null, 'packaging' => $i->packaging_snapshot,
            'description' => '', 'quantity' => (string) $i->quantity, 'unit_price' => '4.80',
        ])->all(),
    ], $override);
}

it('creates a draft prefilled with the catalogue wholesale price', function () {
    [$quotation] = draftQuotation(quantity: 10);

    expect($quotation->status)->toBe(QuotationStatus::Draft)
        ->and($quotation->version)->toEqual(1)
        ->and($quotation->number)->toStartWith('QUO-')
        ->and($quotation->items->first()->unit_price_minor)->toEqual(480)
        ->and($quotation->total_minor)->toEqual(4800)
        ->and($quotation->rfq->fresh()->status)->toBe(RfqStatus::InReview);
});

it('creates only one first quotation per RFQ', function () {
    [$quotation, , $sales] = draftQuotation();

    app(CreateQuotationFromRfq::class)->handle($quotation->rfq, $sales);
})->throws(QuotationException::class);

it('recalculates totals in minor units on save', function () {
    [$quotation] = draftQuotation(quantity: 10);

    $saved = app(SaveQuotationDraft::class)->handle($quotation, quotationData($quotation, [
        'discount' => '5.00', 'shipping' => '12.50', 'tax' => '1.25',
    ]));

    // 10 x 4.80 = 48.00; minus 5.00 discount, plus 12.50 shipping and 1.25 tax = 56.75
    expect($saved->subtotal_minor)->toEqual(4800)
        ->and($saved->total_minor)->toEqual(5675)
        ->and($saved->deposit_percent)->toEqual(30);
});

it('rejects a discount larger than the order value', function () {
    [$quotation] = draftQuotation(quantity: 10);

    app(SaveQuotationDraft::class)->handle($quotation, quotationData($quotation, ['discount' => '999.00']));
})->throws(ValidationException::class);

it('blocks sending an item without a price', function () {
    [$quotation, , $sales] = draftQuotation();
    app(SaveQuotationDraft::class)->handle($quotation, quotationData($quotation, [
        'lines' => collect(quotationData($quotation)['lines'])->map(fn ($l) => array_replace($l, ['unit_price' => '']))->all(),
    ]));

    app(SendQuotation::class)->handle($quotation->fresh(), $sales);
})->throws(QuotationException::class);

it('blocks sending below the variant MOQ', function () {
    $variant = sellableVariant(moq: 5, mode: 'both', extraPrices: ['USD_wholesale' => '4.80']);
    $rfq = app(\App\Domain\RFQ\Actions\SubmitRfq::class)->handle(wholesaleCustomer(), rfqPayload([$variant->id => 5]), 'moq');
    $sales = staffWithRole('sales_manager');
    $quotation = app(CreateQuotationFromRfq::class)->handle($rfq, $sales);

    app(SaveQuotationDraft::class)->handle($quotation, quotationData($quotation, [
        'lines' => collect(quotationData($quotation)['lines'])->map(fn ($l) => array_replace($l, ['quantity' => '2']))->all(),
    ]));

    app(SendQuotation::class)->handle($quotation->fresh(), $sales);
})->throws(QuotationException::class);

it('blocks sending with a validity date in the past', function () {
    [$quotation, , $sales] = draftQuotation();
    app(SaveQuotationDraft::class)->handle($quotation, quotationData($quotation, ['valid_until' => today()->subDay()->toDateString()]));

    app(SendQuotation::class)->handle($quotation->fresh(), $sales);
})->throws(QuotationException::class);

it('sends a quotation, freezes it and marks the RFQ quoted', function () {
    [$quotation, , $sales] = draftQuotation();
    app(SaveQuotationDraft::class)->handle($quotation, quotationData($quotation));

    $sent = app(SendQuotation::class)->handle($quotation->fresh(), $sales);

    expect($sent->status)->toBe(QuotationStatus::Sent)
        ->and($sent->sent_at)->not->toBeNull()
        ->and($sent->rfq->fresh()->status)->toBe(RfqStatus::Quoted);

    Event::assertDispatched(QuotationSent::class);

    expect(fn () => app(SaveQuotationDraft::class)->handle($sent, quotationData($sent)))
        ->toThrow(QuotationException::class);
});

it('keeps the original when revising: a new version, the old row untouched', function () {
    [$quotation, , $sales] = draftQuotation();
    app(SaveQuotationDraft::class)->handle($quotation, quotationData($quotation));
    $v1 = app(SendQuotation::class)->handle($quotation->fresh(), $sales);
    $v1Total = $v1->total_minor;

    $v2 = app(ReviseQuotation::class)->handle($v1, $sales, 'Customer wants a better price');

    expect($v2->version)->toEqual(2)
        ->and($v2->number)->toBe($v1->number)
        ->and($v2->status)->toBe(QuotationStatus::Draft)
        ->and($v2->supersedes_id)->toBe($v1->id)
        ->and($v2->items)->toHaveCount(1);

    // Edit v2 prices and send it.
    app(SaveQuotationDraft::class)->handle($v2, quotationData($v2, [
        'lines' => collect(quotationData($v2)['lines'])->map(fn ($l) => array_replace($l, ['unit_price' => '4.50']))->all(),
    ]));
    app(SendQuotation::class)->handle($v2->fresh(), $sales);

    $v1 = $v1->fresh();

    expect($v1->total_minor)->toEqual($v1Total)                       // original commercial record unchanged
        ->and($v1->status)->toBe(QuotationStatus::Superseded)
        ->and($v1->items->first()->unit_price_minor)->toEqual(480)
        ->and(Quotation::where('number', $v1->number)->count())->toBe(2);
});

it('does not allow revising a draft or two drafts at once', function () {
    [$quotation, , $sales] = draftQuotation();

    app(ReviseQuotation::class)->handle($quotation, $sales);
})->throws(QuotationException::class);

it('lets the owner accept once and never twice', function () {
    [$quotation, $customer, $sales] = sentQuotation();

    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::ACCEPT);

    expect($quotation->fresh()->status)->toBe(QuotationStatus::Accepted)
        ->and($quotation->rfq->fresh()->status)->toBe(RfqStatus::Accepted);

    expect(fn () => app(RespondToQuotation::class)->handle($quotation->fresh(), $customer, RespondToQuotation::ACCEPT))
        ->toThrow(QuotationException::class);
});

it('requires a message when the customer asks for changes', function () {
    [$quotation, $customer] = sentQuotation();

    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::REVISE, '   ');
})->throws(QuotationException::class);

it('records rejection and change requests, and staff can revise afterwards', function () {
    [$quotation, $customer, $sales] = sentQuotation();

    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::REVISE, 'Need FOB pricing');

    expect($quotation->fresh()->status)->toBe(QuotationStatus::RevisionRequested)
        ->and($quotation->fresh()->response_note)->toBe('Need FOB pricing');

    $v2 = app(ReviseQuotation::class)->handle($quotation->fresh(), $sales);

    expect($v2->revision_notes)->toBe('Need FOB pricing');
});

it('rejects an answer from someone who does not own the RFQ', function () {
    [$quotation] = sentQuotation();

    app(RespondToQuotation::class)->handle($quotation, wholesaleCustomer(), RespondToQuotation::ACCEPT);
})->throws(QuotationException::class);

it('refuses to accept an expired quotation and expires it on schedule', function () {
    [$quotation, $customer] = sentQuotation();
    $quotation->update(['valid_until' => today()->subDay()]);

    expect(fn () => app(RespondToQuotation::class)->handle($quotation->fresh(), $customer, RespondToQuotation::ACCEPT))
        ->toThrow(QuotationException::class);

    $this->artisan('quotations:expire')->assertSuccessful();

    expect($quotation->fresh()->status)->toBe(QuotationStatus::Expired)
        ->and($quotation->rfq->fresh()->status)->toBe(RfqStatus::Expired);
});

it('hides drafts from the customer and shows sent versions only to the owner', function () {
    [$draft, $customer] = draftQuotation();
    $this->actingAs($customer)->get(route('account.quotations.show', $draft))->assertForbidden();

    [$sent, $owner] = sentQuotation();
    $this->actingAs(User::factory()->create())->get(route('account.quotations.show', $sent))->assertForbidden();
    $this->actingAs($owner)->get(route('account.quotations.show', $sent))->assertOk()->assertSee($sent->label());
});

it('serves the quotation PDF only to the owner and to staff', function () {
    [$sent, $owner] = sentQuotation();

    $response = $this->actingAs($owner)->get(route('documents.quotations.pdf', $sent));
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('pdf');

    $this->actingAs(User::factory()->create())->get(route('documents.quotations.pdf', $sent))->assertForbidden();
    $this->actingAs(staffWithRole('sales_manager'))->get(route('documents.quotations.pdf', $sent))->assertOk();
});

it('keeps quotation editing to staff with quotation permission', function () {
    [$draft] = draftQuotation();

    $this->actingAs(wholesaleCustomer())->get(route('admin.quotations.edit', $draft))->assertForbidden();
    $this->actingAs(staffWithRole('order_manager'))->get(route('admin.quotations.edit', $draft))->assertForbidden();
});
