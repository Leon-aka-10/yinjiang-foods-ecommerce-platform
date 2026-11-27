<?php

namespace App\Livewire\Storefront;

use App\Domain\Cart\Exceptions\CartException;
use App\Domain\Cart\Services\CartPricer;
use App\Domain\Cart\Services\CartService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.store')]
class CartPage extends Component
{
    public string $error = '';

    public function updateQuantity(int $itemId, string $quantity, CartService $cart): void
    {
        $this->error = '';

        if (! ctype_digit(trim($quantity))) {
            $this->error = __('Please enter a whole number.');

            return;
        }

        try {
            $cart->setQuantity($itemId, (int) $quantity);
        } catch (CartException $e) {
            $this->error = $e->getMessage();
        }

        $this->dispatch('cart-updated');
    }

    public function remove(int $itemId, CartService $cart): void
    {
        $this->error = '';
        $cart->remove($itemId);
        $this->dispatch('cart-updated');
    }

    public function render(CartService $cartService, CartPricer $pricer)
    {
        $cart = $cartService->current();
        $quote = $cart && $cart->items()->exists() ? $pricer->quote($cart) : null;

        return view('livewire.storefront.cart-page', compact('quote'))->title(__('Cart'));
    }
}
