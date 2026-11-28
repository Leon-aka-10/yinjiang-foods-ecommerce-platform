<?php

namespace App\Domain\Payments\Services;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;

class OrderPaymentSync
{
    /**
     * Recompute the order's payment status from its payments and refunds, and start work on it once the
     * first payment (deposit or full amount) is covered. Call inside a transaction that holds the order lock.
     */
    public function sync(Order $order): Order
    {
        $paid = PaymentPlan::paidMinor($order);
        $net = $paid - PaymentPlan::refundedMinor($order);

        $awaitingVerification = Payment::where('order_id', $order->id)
            ->where('status', PaymentRecordStatus::Processing->value)
            ->exists();

        $payment = match (true) {
            $paid > 0 && $net <= 0 => PaymentStatus::Refunded,
            $order->total_minor > 0 && $net >= $order->total_minor => PaymentStatus::Paid,
            $net > 0 => PaymentStatus::PartiallyPaid,
            $awaitingVerification => PaymentStatus::Processing,
            default => PaymentStatus::Pending,
        };

        $updates = ['payment_status' => $payment];

        if ($order->status === OrderStatus::PendingPayment
            && $order->total_minor > 0
            && $net >= PaymentPlan::firstPaymentMinor($order)) {
            $updates['status'] = OrderStatus::Processing;
            $updates['reservation_expires_at'] = null; // paid: the stock hold is now permanent
        }

        $order->update($updates);

        if (isset($updates['status'])) {
            $order->history()->create([
                'from_status' => OrderStatus::PendingPayment->value,
                'to_status' => OrderStatus::Processing->value,
                'note' => 'Payment received',
            ]);
        }

        return $order;
    }
}
