<?php

namespace App\Domain\Orders\Policies;

use App\Domain\Orders\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id || $user->can('orders.view');
    }

    /**
     * Customers may cancel their own unpaid RETAIL orders. A wholesale order exists because a quotation was
     * accepted, so changing it is a conversation with the sales team, not a button.
     */
    public function cancel(User $user, Order $order): bool
    {
        return $order->user_id === $user->id
            && ! $order->isWholesale()
            && $order->isCancellable();
    }
}
