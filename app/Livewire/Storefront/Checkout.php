<?php

namespace App\Livewire\Storefront;

use App\Domain\Cart\Services\CartPricer;
use App\Domain\Cart\Services\CartService;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Orders\Actions\PlaceRetailOrder;
use App\Domain\Orders\Exceptions\CheckoutException;
use App\Domain\Shipping\Services\ShippingCalculator;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.store')]
class Checkout extends Component
{
    /** One token per checkout page: a double click or retry can only ever create one order. */
    public string $token = '';

    public string $shippingAddressId = '';
    public bool $billingSame = true;
    public string $billingAddressId = '';
    public string $notes = '';

    public function mount(CartService $cart)
    {
        $current = $cart->current();

        if (! $current || ! $current->items()->exists()) {
            return $this->redirectRoute('cart');
        }

        $this->token = (string) Str::ulid();

        $user = auth()->user();
        $this->shippingAddressId = (string) ($user->addresses()->where('type', 'shipping')->orderByDesc('is_default')->value('id') ?? '');
        $this->billingAddressId = (string) ($user->addresses()->where('type', 'billing')->orderByDesc('is_default')->value('id') ?? '');
    }

    public function place(PlaceRetailOrder $action, CartService $cartService)
    {
        $this->resetErrorBag();

        $this->validate([
            'shippingAddressId' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['shippingAddressId.required' => __('Please choose a shipping address.')]);

        if (! $this->billingSame && $this->billingAddressId === '') {
            $this->addError('billingAddressId', __('Please choose a billing address.'));

            return;
        }

        $user = auth()->user();
        $shipping = $user->addresses()->findOrFail((int) $this->shippingAddressId); // owner-scoped
        $billing = $this->billingSame ? $shipping : $user->addresses()->findOrFail((int) $this->billingAddressId);

        $cart = $cartService->current();

        if (! $cart) {
            return $this->redirectRoute('cart');
        }

        try {
            $order = $action->handle($user, $cart, $shipping, $billing, $this->token, $this->notes !== '' ? $this->notes : null);
        } catch (InsufficientStockException $e) {
            $this->addError('place', __('Sorry, there is not enough stock left for one of your items (:available available). Please review your cart.', ['available' => $e->available]));

            return;
        } catch (CheckoutException $e) {
            $this->addError('place', $e->getMessage());

            return;
        }

        $this->dispatch('cart-updated');

        return $this->redirectRoute('account.orders.show', ['order' => $order]);
    }

    public function render(CartService $cartService, CartPricer $pricer, ShippingCalculator $calculator)
    {
        $user = auth()->user();
        $cart = $cartService->current();
        $quote = $cart ? $pricer->quote($cart) : null;

        $shippable = $calculator->shippableCountries();
        $shippingAddresses = $user->addresses()->where('type', 'shipping')->orderByDesc('is_default')->get();
        $allAddresses = $user->addresses()->orderBy('type')->orderByDesc('is_default')->get();

        $selected = $shippingAddresses->firstWhere('id', (int) $this->shippingAddressId);
        $shippingQuote = ($selected && $quote) ? $calculator->quote($selected->country_code, $quote->currency) : null;
        $total = ($shippingQuote && $quote) ? $quote->subtotal->add($shippingQuote->amount) : null;

        return view('livewire.storefront.checkout', compact(
            'quote', 'shippable', 'shippingAddresses', 'allAddresses', 'selected', 'shippingQuote', 'total'
        ))->title(__('Checkout'));
    }
}
