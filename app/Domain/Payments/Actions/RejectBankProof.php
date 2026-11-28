<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Services\OrderPaymentSync;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RejectBankProof
{
    public function __construct(private OrderPaymentSync $sync) {}

    /** The proof could not be matched to a bank credit. The customer may upload another. */
    public function handle(Payment $payment, User $staff, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $staff, $reason) {
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentRecordStatus::Processing) {
                throw new PaymentException('Only a payment that is awaiting verification can have its proof rejected.');
            }

            $locked->proofs()->where('status', 'submitted')->update(['status' => 'rejected']);
            $locked->update(['status' => PaymentRecordStatus::Pending, 'rejection_note' => $reason]);
            $this->sync->sync($order);

            $order->history()->create([
                'from_status' => $order->status->value,
                'to_status' => $order->status->value,
                'note' => 'Proof of payment rejected: ' . $reason,
                'user_id' => $staff->id,
            ]);

            return $locked;
        });
    }
}
