<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\PaymentTransaction;
use App\Domain\Payments\Models\Refund;
use App\Domain\Payments\Services\OrderPaymentSync;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordRefund
{
    public function __construct(private OrderPaymentSync $sync) {}

    /**
     * Records a refund that staff have already sent (through the bank or the provider's dashboard).
     * This system does not move money; it keeps the books and the order's payment status correct.
     */
    public function handle(Payment $payment, int $amountMinor, string $reason, User $staff, ?string $providerReference = null): Refund
    {
        if ($amountMinor <= 0) {
            throw new PaymentException('The refund amount must be greater than zero.');
        }

        return DB::transaction(function () use ($payment, $amountMinor, $reason, $staff, $providerReference) {
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentRecordStatus::Paid) {
                throw new PaymentException('Only a paid payment can be refunded.');
            }

            $alreadyRefunded = (int) Refund::where('payment_id', $locked->id)->sum('amount_minor');

            if ($amountMinor > $locked->received_minor - $alreadyRefunded) {
                throw new PaymentException('The refund is larger than the amount still refundable on this payment.');
            }

            $refund = Refund::create([
                'payment_id' => $locked->id,
                'order_id' => $order->id,
                'amount_minor' => $amountMinor,
                'currency' => $locked->currency,
                'reason' => $reason,
                'status' => 'completed',
                'provider_reference' => $providerReference,
                'created_by' => $staff->id,
            ]);

            PaymentTransaction::create([
                'payment_id' => $locked->id,
                'type' => 'refund',
                'provider' => $locked->provider ?? 'bank',
                'transaction_reference' => 'refund-' . $refund->id,
                'status' => 'succeeded',
                'amount_minor' => $amountMinor,
                'currency' => $locked->currency,
                'occurred_at' => now(),
            ]);

            $this->sync->sync($order);

            $order->history()->create([
                'from_status' => $order->status->value,
                'to_status' => $order->status->value,
                'note' => 'Refund recorded: ' . $reason,
                'user_id' => $staff->id,
            ]);

            return $refund;
        });
    }
}
