<?php

namespace App\Livewire\Storefront;

use App\Domain\Cart\Exceptions\CartException;
use App\Domain\Cart\Services\CartService;
use App\Domain\Catalog\Models\ProductVariant;
use Livewire\Component;

class AddToCart extends Component
{
    public int $variantId;
    public string $quantity = '1';
    public string $notice = '';

    public function mount(int $variantId): void
    {
        $variant = ProductVariant::findOrFail($variantId);

        $this->variantId = $variantId;
        $this->quantity = (string) max(1, $variant->moq);
    }

    public function add(CartService $cart): void
    {
        $variant = ProductVariant::findOrFail($this->variantId);
        $min = max(1, (int) $variant->moq);

        $this->validate(
            ['quantity' => ['required', 'integer', 'min:' . $min, 'max:' . config('commerce.cart.max_line_quantity')]],
            ['quantity.min' => __('Minimum order quantity is :count.', ['count' => $min])],
        );

        try {
            $cart->add($this->variantId, (int) $this->quantity);
        } catch (CartException $e) {
            $this->addError('quantity', $e->getMessage());

            return;
        }

        $this->notice = __('Added to cart');
        $this->dispatch('cart-updated');
    }

    public function render()
    {
        $variant = ProductVariant::with('inventory')->findOrFail($this->variantId);

        return view('livewire.storefront.add-to-cart', [
            'available' => (int) $variant->inventory->sum(fn ($row) => $row->available()),
            'min' => max(1, (int) $variant->moq),
        ]);
    }
}
