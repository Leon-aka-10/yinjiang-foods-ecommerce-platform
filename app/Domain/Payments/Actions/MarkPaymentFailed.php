<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Services\OrderPaymentSync;
use Illuminate\Support\Facades\DB;

class MarkPaymentFailed
{
    public function __construct(private OrderPaymentSync $sync) {}

    /** A paid payment is never downgraded. $status is failed or cancelled. */
    public function handle(Payment $payment, string $reason, PaymentRecordStatus $status = PaymentRecordStatus::Failed): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $status) {
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOpen()) {
                return $locked;
            }

            $locked->update(['status' => $status, 'failure_reason' => $reason]);
            $this->sync->sync($order);

            return $locked;
        });
    }
}
