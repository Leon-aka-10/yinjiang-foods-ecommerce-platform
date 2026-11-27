<?php

use App\Domain\Catalog\Models\ProductPrice;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Orders\Actions\CancelOrder;
use App\Domain\Orders\Actions\PlaceRetailOrder;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Orders\Exceptions\CheckoutException;
use App\Domain\Orders\Models\Order;
use App\Livewire\Storefront\Checkout;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(fn () => $this->seed([CurrencySeeder::class, RoleSeeder::class]));

it('places a retail order, reserves stock and converts the cart', function () {
    $variant = sellableVariant(stock: 10);
    shippingZone('SG', ['USD' => '8.00']);
    [$user, $address] = checkoutUser('SG');
    $cart = cartWith($user, $variant, 2);

    $order = app(PlaceRetailOrder::class)->handle($user, $cart, $address, $address, 'key-1');

    expect($order->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and($order->currency)->toBe('USD')
        ->and($order->subtotal_minor)->toEqual(1198)
        ->and($order->shipping_minor)->toEqual(800)
        ->and($order->total_minor)->toEqual(1998)
        ->and($order->items)->toHaveCount(1)
        ->and($order->history)->toHaveCount(1)
        ->and($cart->fresh()->status)->toBe('converted');

    expect(Inventory::where('variant_id', $variant->id)->first()->quantity_reserved)->toEqual(2)
        ->and(InventoryMovement::where('reference_id', $order->id)->count())->toBe(1);
});

it('keeps the price the customer agreed to when the catalogue price changes later', function () {
    [$order, $variant] = placedOrder(quantity: 1);

    ProductPrice::where('variant_id', $variant->id)->update(['amount_minor' => 9999]);

    $item = $order->fresh()->items->first();

    expect($item->unit_price_minor)->toEqual(599)
        ->and($order->fresh()->total_minor)->toEqual(1399);
});

it('does not create an order or leak a reservation when stock is short', function () {
    $variant = sellableVariant(stock: 1);
    shippingZone('SG');
    [$user, $address] = checkoutUser('SG');
    $cart = cartWith($user, $variant, 2);

    expect(fn () => app(PlaceRetailOrder::class)->handle($user, $cart, $address, $address, 'short'))
        ->toThrow(CheckoutException::class);

    expect(Order::count())->toBe(0)
        ->and(Inventory::where('variant_id', $variant->id)->first()->quantity_reserved)->toEqual(0)
        ->and($cart->fresh()->status)->toBe('active');
});

it('refuses to reserve more than is available at the row-lock level', function () {
    $variant = sellableVariant(stock: 3);

    expect(fn () => app(InventoryService::class)->reserve(new Order(['reference' => 'X']), [$variant->id => 5]))
        ->toThrow(InsufficientStockException::class);

    expect(Inventory::where('variant_id', $variant->id)->first()->quantity_reserved)->toEqual(0);
});

it('lets only the first of two buyers take the last unit', function () {
    $variant = sellableVariant(stock: 1);
    shippingZone('SG');
    [$userA, $addressA] = checkoutUser('SG');
    [$userB, $addressB] = checkoutUser('SG');
    $cartA = cartWith($userA, $variant, 1);
    $cartB = cartWith($userB, $variant, 1);

    app(PlaceRetailOrder::class)->handle($userA, $cartA, $addressA, $addressA, 'a');

    expect(fn () => app(PlaceRetailOrder::class)->handle($userB, $cartB, $addressB, $addressB, 'b'))
        ->toThrow(CheckoutException::class);

    expect(Order::count())->toBe(1)
        ->and(Inventory::where('variant_id', $variant->id)->first()->quantity_reserved)->toEqual(1);
});

it('is idempotent: the same key never creates a second order or a second reservation', function () {
    $variant = sellableVariant(stock: 10);
    shippingZone('SG');
    [$user, $address] = checkoutUser('SG');
    $cart = cartWith($user, $variant, 2);

    $first = app(PlaceRetailOrder::class)->handle($user, $cart, $address, $address, 'same-key');
    $second = app(PlaceRetailOrder::class)->handle($user, $cart->fresh(), $address, $address, 'same-key');

    expect($second->id)->toBe($first->id)
        ->and(Order::count())->toBe(1)
        ->and(Inventory::where('variant_id', $variant->id)->first()->quantity_reserved)->toEqual(2);
});

it('blocks addresses in countries we do not ship to', function () {
    $variant = sellableVariant();
    shippingZone('SG');
    [$user, $address] = checkoutUser('BR');
    $cart = cartWith($user, $variant, 1);

    app(PlaceRetailOrder::class)->handle($user, $cart, $address, $address, 'br');
})->throws(CheckoutException::class);

it('blocks checkout when the zone has no rate in the order currency', function () {
    $variant = sellableVariant(extraPrices: ['CNY_retail' => '39.00']);
    shippingZone('SG', ['USD' => '8.00']); // no CNY rate
    [$user, $address] = checkoutUser('SG');
    $cart = cartWith($user, $variant, 1);

    session(['currency' => 'CNY']);

    app(PlaceRetailOrder::class)->handle($user, $cart, $address, $address, 'cny');
})->throws(CheckoutException::class);

it('releases stock when an unpaid order is cancelled, and only once', function () {
    [$order, $variant, $user] = placedOrder(quantity: 3);

    expect(app(CancelOrder::class)->handle($order, 'test', $user))->toBeTrue();
    expect(app(CancelOrder::class)->handle($order, 'again', $user))->toBeFalse();

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and(Inventory::where('variant_id', $variant->id)->first()->quantity_reserved)->toEqual(0);
});

it('cancels expired unpaid orders but leaves orders whose payment is processing alone', function () {
    [$expired, $variant] = placedOrder(quantity: 1);
    [$holding] = placedOrder(quantity: 1);

    $expired->update(['reservation_expires_at' => now()->subMinute()]);
    $holding->update(['reservation_expires_at' => now()->subMinute(), 'payment_status' => PaymentStatus::Processing]);

    $this->artisan('orders:release-expired')->assertSuccessful();

    expect($expired->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($holding->fresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and(Inventory::where('variant_id', $variant->id)->first()->quantity_reserved)->toEqual(0);
});

it('shows an order only to its owner', function () {
    [$order, , $owner] = placedOrder();
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->get(route('account.orders.show', $order))->assertForbidden();
    $this->actingAs($owner)->get(route('account.orders.show', $order))->assertOk()->assertSee($order->reference);
});

it('places an order through the checkout page', function () {
    $variant = sellableVariant(stock: 5);
    shippingZone('SG');
    [$user, $address] = checkoutUser('SG');
    cartWith($user, $variant, 1);

    Livewire::actingAs($user)->test(Checkout::class)
        ->set('shippingAddressId', (string) $address->id)
        ->call('place')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(Order::count())->toBe(1);
});
