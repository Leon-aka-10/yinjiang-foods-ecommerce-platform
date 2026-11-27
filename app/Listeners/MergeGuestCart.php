<?php

namespace App\Listeners;

use App\Domain\Cart\Services\CartService;
use Illuminate\Auth\Events\Login;

class MergeGuestCart
{
    public function handle(Login $event): void
    {
        $token = session(CartService::TOKEN_KEY);

        if ($token) {
            app(CartService::class)->mergeGuestInto($event->user, $token);
        }
    }
}
