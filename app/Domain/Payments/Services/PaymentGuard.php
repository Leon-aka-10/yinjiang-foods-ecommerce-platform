<?php

namespace App\Domain\Payments\Services;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Models\User;

final class PaymentGuard
{
    /** Only the customer who owns the order can pay it, and only while something is still due. */
    public static function assertPayable(Order $order, User $user): void
    {
        if ($order->user_id !== $user->id) {
            throw new PaymentException(__('This order cannot be paid right now.'));
        }

        $payableStatus = in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Processing], true);
        $unpaid = ! in_array($order->payment_status, [PaymentStatus::Paid, PaymentStatus::Refunded], true);

        if (! $payableStatus || ! $unpaid || PaymentPlan::dueNowMinor($order) <= 0) {
            throw new PaymentException(__('This order cannot be paid right now.'));
        }
    }
}
