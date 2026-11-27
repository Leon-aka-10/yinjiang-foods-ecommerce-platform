<?php

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\OrderType;
use App\Domain\Orders\Models\Order;
use App\Domain\Quotations\Actions\RespondToQuotation;
use App\Domain\Quotations\Actions\SaveQuotationDraft;
use App\Domain\Quotations\Actions\SendQuotation;
use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Mail\QuotationSentMail;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([CurrencySeeder::class, RoleSeeder::class]);
    Storage::fake(config('commerce.documents_disk'));
});

/** A sent quotation with discount, shipping, tax, deposit and terms. */
function negotiatedQuotation(): array
{
    [$quotation, $customer, $sales] = draftQuotation(quantity: 10);

    $quotation->load('items');
    app(SaveQuotationDraft::class)->handle($quotation, [
        'currency' => $quotation->currency, 'valid_until' => today()->addDays(14)->toDateString(),
        'incoterm' => 'CIF', 'payment_terms' => '30% deposit, balance before shipment', 'deposit_percent' => '30',
        'customer_notes' => '', 'internal_notes' => 'floor price 4.20', 'discount' => '5.00', 'shipping' => '12.50', 'tax' => '1.25',
        'lines' => $quotation->items->map(fn ($i) => [
            'rfq_item_id' => $i->rfq_item_id, 'variant_id' => $i->variant_id, 'sku' => $i->sku_snapshot,
            'name' => $i->name_snapshot, 'name_zh' => null, 'packaging' => $i->packaging_snapshot,
            'description' => '', 'quantity' => (string) $i->quantity, 'unit_price' => '4.80',
        ])->all(),
    ]);

    $sent = app(SendQuotation::class)->handle($quotation->fresh(), $sales);

    return [$sent, $customer, $sales];
}

it('stores the PDF and emails it to the customer when a quotation is sent', function () {
    Mail::fake();

    [$quotation] = negotiatedQuotation();

    $quotation = $quotation->fresh();

    expect($quotation->pdf_path)->not->toBeNull();
    Storage::disk(config('commerce.documents_disk'))->assertExists($quotation->pdf_path);

    Mail::assertQueued(QuotationSentMail::class, fn ($mail) => $mail->hasTo($quotation->rfq->contact_email));
    expect($quotation->events->pluck('event_type'))->toContain('emailed');
});

it('serves the stored PDF that was sent', function () {
    Mail::fake();
    [$quotation, $customer] = negotiatedQuotation();

    $this->actingAs($customer)->get(route('documents.quotations.pdf', $quotation->fresh()))->assertOk();
});

it('turns an accepted quotation into exactly one wholesale order with the agreed figures', function () {
    Mail::fake();
    [$quotation, $customer] = negotiatedQuotation();

    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::ACCEPT);

    $order = Order::where('quotation_id', $quotation->id)->firstOrFail();

    expect(Order::count())->toBe(1)
        ->and($order->order_type)->toBe(OrderType::Wholesale)
        ->and($order->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->user_id)->toBe($customer->id)
        ->and($order->currency)->toBe('USD')
        ->and($order->subtotal_minor)->toEqual(4800)
        ->and($order->discount_minor)->toEqual(500)
        ->and($order->shipping_minor)->toEqual(1250)
        ->and($order->tax_minor)->toEqual(125)
        ->and($order->total_minor)->toEqual(5675)
        ->and($order->deposit_percent)->toEqual(30)
        ->and($order->incoterm)->toBe('CIF')
        ->and($order->reservation_expires_at)->toBeNull()
        ->and($order->items)->toHaveCount(1)
        ->and($order->items->first()->unit_price_minor)->toEqual(480);
});

it('never creates a second order for the same quotation', function () {
    Mail::fake();
    [$quotation, $customer] = negotiatedQuotation();

    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::ACCEPT);

    expect(fn () => app(RespondToQuotation::class)->handle($quotation->fresh(), $customer, RespondToQuotation::ACCEPT))
        ->toThrow(QuotationException::class);

    expect(Order::where('quotation_id', $quotation->id)->count())->toBe(1);
});

it('does not create an order for a rejected quotation or a change request', function () {
    Mail::fake();
    [$quotation, $customer] = negotiatedQuotation();

    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::REVISE, 'Lower the price');

    expect(Order::count())->toBe(0)
        ->and($quotation->fresh()->status)->toBe(QuotationStatus::RevisionRequested);
});

it('keeps the order figures if the quotation catalogue prices change afterwards', function () {
    Mail::fake();
    [$quotation, $customer] = negotiatedQuotation();
    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::ACCEPT);

    \App\Domain\Catalog\Models\ProductPrice::query()->update(['amount_minor' => 999999]);

    expect(Order::first()->total_minor)->toEqual(5675);
});

it('lets the customer see the wholesale order but not cancel it', function () {
    Mail::fake();
    [$quotation, $customer] = negotiatedQuotation();
    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::ACCEPT);
    $order = Order::firstOrFail();

    $this->actingAs($customer)->get(route('account.orders.show', $order))
        ->assertOk()->assertSee($order->reference)->assertSee('30%');

    expect($customer->can('cancel', $order))->toBeFalse()
        ->and(User::factory()->create()->can('view', $order))->toBeFalse();
});

it('leaves wholesale orders alone when the reservation expiry job runs', function () {
    Mail::fake();
    [$quotation, $customer] = negotiatedQuotation();
    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::ACCEPT);

    $this->artisan('orders:release-expired')->assertSuccessful();

    expect(Order::first()->status)->toBe(OrderStatus::PendingPayment);
});
