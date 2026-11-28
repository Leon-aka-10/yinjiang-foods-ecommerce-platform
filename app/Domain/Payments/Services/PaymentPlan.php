<?php

namespace App\Domain\Payments\Services;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\Refund;

/** How much an order has been paid, refunded, and what is due next. All integer minor units. */
final class PaymentPlan
{
    public static function paidMinor(Order $order): int
    {
        return (int) Payment::where('order_id', $order->id)
            ->where('status', PaymentRecordStatus::Paid->value)
            ->sum('received_minor');
    }

    public static function refundedMinor(Order $order): int
    {
        return (int) Refund::where('order_id', $order->id)->where('status', 'completed')->sum('amount_minor');
    }

    public static function netPaidMinor(Order $order): int
    {
        return self::paidMinor($order) - self::refundedMinor($order);
    }

    public static function outstandingMinor(Order $order): int
    {
        return max(0, $order->total_minor - self::netPaidMinor($order));
    }

    /** What must be received before work on the order starts: the deposit if one was agreed, else the total. */
    public static function firstPaymentMinor(Order $order): int
    {
        if ($order->isWholesale() && $order->deposit_percent) {
            return intdiv($order->total_minor * $order->deposit_percent + 99, 100); // rounded up, integers only
        }

        return $order->total_minor;
    }

    /** The amount to ask for in the next payment. */
    public static function dueNowMinor(Order $order): int
    {
        $outstanding = self::outstandingMinor($order);

        if (self::netPaidMinor($order) <= 0 && $order->isWholesale() && $order->deposit_percent) {
            return min($outstanding, self::firstPaymentMinor($order));
        }

        return $outstanding;
    }

    public static function kindFor(Order $order, int $amountMinor): PaymentKind
    {
        if (self::netPaidMinor($order) > 0) {
            return PaymentKind::Balance;
        }

        return $amountMinor < $order->total_minor ? PaymentKind::Deposit : PaymentKind::Full;
    }
}
