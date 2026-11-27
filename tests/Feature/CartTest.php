<?php

use App\Domain\Cart\Exceptions\CartException;
use App\Domain\Cart\Models\Cart;
use App\Domain\Cart\Services\CartPricer;
use App\Domain\Cart\Services\CartService;
use App\Livewire\Storefront\AddToCart;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(fn () => $this->seed([CurrencySeeder::class, RoleSeeder::class]));

it('lets a guest add to a session cart and sums repeated adds', function () {
    $variant = sellableVariant();

    Livewire::test(AddToCart::class, ['variantId' => $variant->id])
        ->call('add')->assertHasNoErrors()
        ->call('add')->assertHasNoErrors();

    $cart = Cart::whereNotNull('token')->firstOrFail();

    expect($cart->items)->toHaveCount(1)
        ->and($cart->items->first()->quantity)->toEqual(2);
});

it('enforces the variant MOQ', function () {
    $variant = sellableVariant(moq: 5);

    Livewire::test(AddToCart::class, ['variantId' => $variant->id])
        ->set('quantity', '2')
        ->call('add')
        ->assertHasErrors('quantity');

    expect(Cart::count())->toBe(0);
});

it('refuses products that cannot be bought online', function () {
    $variant = sellableVariant(mode: 'enquiry_only');

    expect(fn () => app(CartService::class)->add($variant->id, 1))->toThrow(CartException::class);
});

it('merges the guest cart into the user cart at login', function () {
    $variant = sellableVariant();
    $user = User::factory()->create();

    $token = (string) Str::ulid();
    session([CartService::TOKEN_KEY => $token]);

    $guest = Cart::create(['token' => $token, 'status' => 'active']);
    $guest->items()->create(['variant_id' => $variant->id, 'quantity' => 2]);

    $userCart = Cart::create(['user_id' => $user->id, 'status' => 'active']);
    $userCart->items()->create(['variant_id' => $variant->id, 'quantity' => 1]);

    event(new Login('web', $user, false));

    expect(Cart::find($guest->id))->toBeNull()
        ->and($userCart->items()->first()->quantity)->toEqual(3);
});

it('prices the whole cart in one currency and never converts', function () {
    $both = sellableVariant(extraPrices: ['CNY_retail' => '39.00']);
    $usdOnly = sellableVariant();
    $user = User::factory()->create();

    $cart = Cart::create(['user_id' => $user->id, 'status' => 'active']);
    $cart->items()->create(['variant_id' => $both->id, 'quantity' => 1]);

    session(['currency' => 'CNY']);
    expect(app(CartPricer::class)->quote($cart)->currency)->toBe('CNY');

    $cart->items()->create(['variant_id' => $usdOnly->id, 'quantity' => 1]);
    $quote = app(CartPricer::class)->quote($cart);

    expect($quote->currency)->toBe('USD')
        ->and($quote->usesFallbackCurrency())->toBeTrue()
        ->and($quote->subtotal->amountMinor)->toEqual(1198);
});

it('flags out-of-stock and below-MOQ lines and blocks checkout', function () {
    $variant = sellableVariant(stock: 1);
    $user = User::factory()->create();
    $cart = cartWith($user, $variant, 3);

    $quote = app(CartPricer::class)->quote($cart);

    expect($quote->checkoutReady)->toBeFalse()
        ->and($quote->lines[0]->issues[0])->toContain('Only 1 left');
});
