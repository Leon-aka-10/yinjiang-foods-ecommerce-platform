<?php

use App\Domain\Identity\Actions\ApproveWholesaleAccount;
use App\Domain\RFQ\Actions\CancelRfq;
use App\Domain\RFQ\Actions\SubmitRfq;
use App\Domain\RFQ\Enums\RfqStatus;
use App\Domain\RFQ\Models\Rfq;
use App\Livewire\Account\RfqForm;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(fn () => $this->seed([CurrencySeeder::class, RoleSeeder::class]));

it('submits an RFQ with snapshots and an audit event', function () {
    $variant = sellableVariant(moq: 5, mode: 'wholesale');
    $user = wholesaleCustomer();

    $rfq = app(SubmitRfq::class)->handle($user, rfqPayload([$variant->id => 10]), 'k1');

    expect($rfq->status)->toBe(RfqStatus::Submitted)
        ->and($rfq->reference)->toStartWith('RFQ-')
        ->and($rfq->items)->toHaveCount(1)
        ->and($rfq->items->first()->sku_snapshot)->toBe($variant->sku)
        ->and($rfq->items->first()->quantity)->toEqual(10)
        ->and($rfq->events)->toHaveCount(1);
});

it('rejects quantities below the variant MOQ', function () {
    $variant = sellableVariant(moq: 5, mode: 'wholesale');

    app(SubmitRfq::class)->handle(wholesaleCustomer(), rfqPayload([$variant->id => 2]), 'k2');
})->throws(ValidationException::class);

it('rejects retail-only products', function () {
    $variant = sellableVariant(mode: 'retail');

    app(SubmitRfq::class)->handle(wholesaleCustomer(), rfqPayload([$variant->id => 5]), 'k3');
})->throws(ValidationException::class);

it('accepts enquiry-only products', function () {
    $variant = sellableVariant(mode: 'enquiry_only');

    $rfq = app(SubmitRfq::class)->handle(wholesaleCustomer(), rfqPayload([$variant->id => 1]), 'k4');

    expect($rfq->items)->toHaveCount(1);
});

it('is idempotent for the same token', function () {
    $variant = sellableVariant(mode: 'both');
    $user = wholesaleCustomer();

    $first = app(SubmitRfq::class)->handle($user, rfqPayload([$variant->id => 3]), 'same');
    $second = app(SubmitRfq::class)->handle($user, rfqPayload([$variant->id => 3]), 'same');

    expect($second->id)->toBe($first->id)->and(Rfq::count())->toBe(1);
});

it('lets a customer cancel before any quotation, once', function () {
    $variant = sellableVariant(mode: 'both');
    $user = wholesaleCustomer();
    $rfq = app(SubmitRfq::class)->handle($user, rfqPayload([$variant->id => 3]), 'c1');

    expect(app(CancelRfq::class)->handle($rfq, $user))->toBeTrue()
        ->and(app(CancelRfq::class)->handle($rfq, $user))->toBeFalse()
        ->and($rfq->fresh()->status)->toBe(RfqStatus::Cancelled);
});

it('shows an RFQ only to its owner and to staff with RFQ access', function () {
    $variant = sellableVariant(mode: 'both');
    $owner = wholesaleCustomer();
    $rfq = app(SubmitRfq::class)->handle($owner, rfqPayload([$variant->id => 3]), 'v1');

    $this->actingAs(User::factory()->create())->get(route('account.rfqs.show', $rfq))->assertForbidden();
    $this->actingAs($owner)->get(route('account.rfqs.show', $rfq))->assertOk()->assertSee($rfq->reference);
    $this->actingAs(staffWithRole('sales_manager'))->get(route('admin.rfqs.show', $rfq))->assertOk();
});

it('keeps the RFQ inbox away from customers and warehouse staff', function () {
    $this->actingAs(wholesaleCustomer())->get(route('admin.rfqs.index'))->assertForbidden();
    $this->actingAs(staffWithRole('inventory_manager'))->get(route('admin.rfqs.index'))->assertForbidden();
    $this->actingAs(staffWithRole('sales_manager'))->get(route('admin.rfqs.index'))->assertOk();
});

it('submits an RFQ through the form', function () {
    $variant = sellableVariant(moq: 2, mode: 'both');
    $user = User::factory()->create(['status' => 'active', 'company_name' => 'Acme Imports', 'phone' => '+65 6123 4567']);

    Livewire::actingAs($user)->test(RfqForm::class)
        ->set('destination_country', 'SG')
        ->set('ship_address_line1', '1 Harbour Road')
        ->set('ship_city', 'Singapore')
        ->set('lines.0.product_id', (string) $variant->product_id)
        ->set('lines.0.variant_id', (string) $variant->id)
        ->set('lines.0.quantity', '10')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(Rfq::count())->toBe(1);
});

it('approves and revokes wholesale accounts, which gates wholesale prices', function () {
    $customer = User::factory()->create(['status' => 'active']);
    $customer->assignRole('retail_customer');

    expect($customer->canSeeWholesalePrices())->toBeFalse();

    app(ApproveWholesaleAccount::class)->handle($customer);
    $customer = $customer->fresh();

    expect($customer->canSeeWholesalePrices())->toBeTrue()
        ->and($customer->hasRole('wholesale_customer'))->toBeTrue();

    app(ApproveWholesaleAccount::class)->revoke($customer);

    expect($customer->fresh()->canSeeWholesalePrices())->toBeFalse();
});

it('does not let staff accounts be converted into customers', function () {
    app(ApproveWholesaleAccount::class)->handle(staffWithRole('sales_manager'));
})->throws(DomainException::class);
