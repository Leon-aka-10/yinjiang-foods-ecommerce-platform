<?php

namespace App\Livewire\Storefront;

use App\Domain\Cart\Services\CartService;
use Livewire\Attributes\On;
use Livewire\Component;

class CartBadge extends Component
{
    #[On('cart-updated')]
    public function refresh(): void
    {
        // Re-rendering is all that is needed.
    }

    public function render()
    {
        return view('livewire.storefront.cart-badge', ['count' => app(CartService::class)->count()]);
    }
}
