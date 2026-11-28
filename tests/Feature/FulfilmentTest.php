<?php

use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Orders\Actions\AdminCancelOrder;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Payments\Actions\StartBankTransfer;
use App\Domain\Payments\Actions\SubmitBankProof;
use App\Domain\Shipping\Actions\AddShipmentEvent;
use App\Domain\Shipping\Actions\AttachShipmentDocument;
use App\Domain\Shipping\Actions\CancelShipment;
use App\Domain\Shipping\Actions\CreateShipment;
use App\Domain\Shipping\Actions\MarkShipmentShipped;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\FinanceRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([CurrencySeeder::class, RoleSeeder::class, FinanceRoleSeeder::class]);
    Storage::fake(config('commerce.documents_disk'));
    Notification::fake();
});

function allItems($order): array
{
    return $order->items->mapWithKeys(fn ($i) => [$i->id => $i->quantity])->all();
}

it('ships a paid retail order, consumes the reservation and completes the order on delivery', function () {
    [$order, $variant] = paidOrder(quantity: 2, stock: 10);
    $staff = staffWithRole('order_manager');

    $shipment = app(CreateShipment::class)->handle($order, allItems($order), 'DHL', 'TRK123', null, $staff);
    expect($shipment->status)->toBe(ShipmentStatus::Preparing);

    // Nothing leaves stock until the shipment is marked shipped.
    expect(Inventory::where('variant_id', $variant->id)->first()->quantity_on_hand)->toEqual(10);

    app(MarkShipmentShipped::class)->handle($shipment, $staff);

    $row = Inventory::where('variant_id', $variant->id)->first();

    expect($row->quantity_on_hand)->toEqual(8)
        ->and($row->quantity_reserved)->toEqual(0)
        ->and(InventoryMovement::where('variant_id', $variant->id)->where('movement_type', 'sale')->first()->quantity)->toEqual(-2)
        ->and($order->fresh()->status)->toBe(OrderStatus::Shipped);

    app(AddShipmentEvent::class)->handle($shipment->fresh(), ShipmentStatus::Delivered, 'Signed for', null, $staff);

    expect($order->fresh()->status)->toBe(OrderStatus::Delivered);
});

it('keeps the order in processing until every item has shipped', function () {
    [$order, $variant] = paidOrder(quantity: 3, stock: 10);
    $staff = staffWithRole('order_manager');
    $itemId = $order->items->first()->id;

    $first = app(CreateShipment::class)->handle($order, [$itemId => 1], 'DHL', null, null, $staff);
    app(MarkShipmentShipped::class)->handle($first, $staff);

    expect($order->fresh()->status)->toBe(OrderStatus::Processing)
        ->and(Inventory::where('variant_id', $variant->id)->first()->quantity_reserved)->toEqual(2);

    $second = app(CreateShipment::class)->handle($order->fresh(), [$itemId => 2], 'DHL', null, null, $staff);
    app(MarkShipmentShipped::class)->handle($second, $staff);

    expect($order->fresh()->status)->toBe(OrderStatus::Shipped);
});

it('refuses to ship more than was ordered, across shipments', function () {
    [$order] = paidOrder(quantity: 2);
    $staff = staffWithRole('order_manager');
    $itemId = $order->items->first()->id;

    app(CreateShipment::class)->handle($order, [$itemId => 2], null, null, null, $staff);
    app(CreateShipment::class)->handle($order->fresh(), [$itemId => 1], null, null, null, $staff);
})->throws(FulfilmentException::class);

it('refuses to ship an order that is not fully paid when payment before shipping is required', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    config(['payments.bank_transfer.accounts' => ['*' => ['account_name' => 'T', 'bank_name' => 'B', 'account_number' => '1', 'swift' => 'X']]]);

    // A wholesale order with a deposit is in processing after the deposit, but not fully paid.
    $order->update(['order_type' => 'wholesale', 'deposit_percent' => 30, 'reservation_expires_at' => null]);
    $payment = app(StartBankTransfer::class)->handle($order->fresh(), $user);
    app(\App\Domain\Payments\Actions\ConfirmPayment::class)->handle($payment, $payment->amount_minor, 'TXN-DEP', 'bank', staffWithRole('finance_manager'));

    $staff = staffWithRole('order_manager');
    $order = $order->fresh(['items']);
    $shipment = app(CreateShipment::class)->handle($order, allItems($order), 'DHL', null, null, $staff);

    expect(fn () => app(MarkShipmentShipped::class)->handle($shipment, $staff))->toThrow(FulfilmentException::class, 'not fully paid');

    config(['fulfilment.require_full_payment_before_shipping' => false]);
    app(MarkShipmentShipped::class)->handle($shipment->fresh(), $staff);

    expect($shipment->fresh()->status)->toBe(ShipmentStatus::Shipped);
});

it('ships a wholesale line from free stock and fails cleanly when there is none', function () {
    [$order, $variant] = paidOrder(quantity: 4, stock: 10);

    // Make it behave like a wholesale line: no reservation held.
    \App\Domain\Orders\Models\OrderItem::where('order_id', $order->id)->update(['warehouse_id' => null]);
    Inventory::where('variant_id', $variant->id)->update(['quantity_reserved' => 0]);

    $staff = staffWithRole('order_manager');
    $order = $order->fresh(['items']);
    $shipment = app(CreateShipment::class)->handle($order, allItems($order), null, null, null, $staff);

    Inventory::where('variant_id', $variant->id)->update(['quantity_on_hand' => 3]);

    expect(fn () => app(MarkShipmentShipped::class)->handle($shipment, $staff))->toThrow(FulfilmentException::class, 'Not enough stock');

    expect($shipment->fresh()->status)->toBe(ShipmentStatus::Preparing)
        ->and(Inventory::where('variant_id', $variant->id)->first()->quantity_on_hand)->toEqual(3)
        ->and(InventoryMovement::where('movement_type', 'sale')->count())->toBe(0);

    Inventory::where('variant_id', $variant->id)->update(['quantity_on_hand' => 10]);
    app(MarkShipmentShipped::class)->handle($shipment->fresh(), $staff);

    expect(Inventory::where('variant_id', $variant->id)->first()->quantity_on_hand)->toEqual(6);
});

it('cancels a shipment only while it is being prepared', function () {
    [$order] = paidOrder(quantity: 1);
    $staff = staffWithRole('order_manager');

    $shipment = app(CreateShipment::class)->handle($order, allItems($order), null, null, null, $staff);
    app(CancelShipment::class)->handle($shipment, $staff);
    expect($shipment->fresh()->status)->toBe(ShipmentStatus::Cancelled);

    $again = app(CreateShipment::class)->handle($order->fresh(), allItems($order), null, null, null, $staff);
    app(MarkShipmentShipped::class)->handle($again, $staff);

    expect(fn () => app(CancelShipment::class)->handle($again->fresh(), $staff))->toThrow(FulfilmentException::class);
});

it('only allows valid tracking status changes', function () {
    [$order] = paidOrder(quantity: 1);
    $staff = staffWithRole('order_manager');
    $shipment = app(CreateShipment::class)->handle($order, allItems($order), null, null, null, $staff);

    expect(fn () => app(AddShipmentEvent::class)->handle($shipment, ShipmentStatus::Delivered, null, null, $staff))
        ->toThrow(FulfilmentException::class); // not shipped yet
});

it('lets staff cancel an unshipped paid order, releasing stock and flagging the refund', function () {
    [$order, $variant] = paidOrder(quantity: 2, stock: 10);

    app(AdminCancelOrder::class)->handle($order, 'Customer asked', staffWithRole('order_manager'));

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and(Inventory::where('variant_id', $variant->id)->first()->quantity_reserved)->toEqual(0)
        ->and($order->fresh()->history->pluck('note')->join(' '))->toContain('refund required');
});

it('will not cancel an order that has shipped or has a payment awaiting verification', function () {
    [$order] = paidOrder(quantity: 1);
    $staff = staffWithRole('order_manager');
    $shipment = app(CreateShipment::class)->handle($order, allItems($order), null, null, null, $staff);
    app(MarkShipmentShipped::class)->handle($shipment, $staff);

    expect(fn () => app(AdminCancelOrder::class)->handle($order->fresh(), 'Too late', $staff))->toThrow(FulfilmentException::class);

    [$pending, , $user] = placedOrder(quantity: 1);
    config(['payments.bank_transfer.accounts' => ['*' => ['account_name' => 'T', 'bank_name' => 'B', 'account_number' => '1', 'swift' => 'X']]]);
    $payment = app(StartBankTransfer::class)->handle($pending, $user);
    app(SubmitBankProof::class)->handle($payment, $user, UploadedFile::fake()->create('r.pdf', 50, 'application/pdf'));

    expect(fn () => app(AdminCancelOrder::class)->handle($pending->fresh(), 'Cancel', $staff))->toThrow(FulfilmentException::class, 'awaiting verification');
});

it('shows tracking and customer-visible documents to the customer only', function () {
    [$order, , $user] = paidOrder(quantity: 1);
    $staff = staffWithRole('order_manager');
    $shipment = app(CreateShipment::class)->handle($order, allItems($order), 'DHL', 'TRK-777', null, $staff);
    app(MarkShipmentShipped::class)->handle($shipment, $staff);

    $visible = app(AttachShipmentDocument::class)->handle($shipment->fresh(), UploadedFile::fake()->create('pl.pdf', 20, 'application/pdf'), 'packing_list', true, $staff);
    $hidden = app(AttachShipmentDocument::class)->handle($shipment->fresh(), UploadedFile::fake()->create('cost.pdf', 20, 'application/pdf'), 'other', false, $staff);

    $this->actingAs($user)->get(route('account.orders.show', $order))->assertOk()->assertSee('TRK-777');

    $this->actingAs($user)->get(route('documents.shipment-documents.show', $visible))->assertOk();
    $this->actingAs($user)->get(route('documents.shipment-documents.show', $hidden))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('documents.shipment-documents.show', $visible))->assertForbidden();
    $this->actingAs($staff)->get(route('documents.shipment-documents.show', $hidden))->assertOk();
});

it('keeps shipping and order screens to staff who may use them', function () {
    [$order] = paidOrder(quantity: 1);

    $this->actingAs(User::factory()->create())->get(route('admin.orders.show', $order))->assertForbidden();
    $this->actingAs(staffWithRole('order_manager'))->get(route('admin.orders.show', $order))->assertOk()->assertSee($order->reference);
    $this->actingAs(staffWithRole('inventory_manager'))->get(route('admin.orders.index'))->assertForbidden();
});
