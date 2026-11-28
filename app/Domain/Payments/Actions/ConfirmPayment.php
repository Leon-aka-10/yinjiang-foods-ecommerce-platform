<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Events\PaymentConfirmed;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\PaymentTransaction;
use App\Domain\Payments\Services\OrderPaymentSync;
use App\Domain\Payments\Services\PaymentPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ConfirmPayment
{
    public function __construct(private OrderPaymentSync $sync, private IssueInvoice $invoices) {}

    /**
     * The only place a payment becomes "paid". Called by the verified webhook and by finance staff.
     *
     * @param string $provider   stripe | sandbox | bank
     * @param array  $payload    provider data kept on the transaction for audit
     */
    public function handle(
        Payment $payment,
        int $receivedMinor,
        string $transactionReference,
        string $provider,
        ?User $verifier = null,
        ?string $bankReference = null,
        array $payload = [],
    ): Payment {
        if ($receivedMinor <= 0) {
            throw new PaymentException('The received amount must be greater than zero.');
        }

        return DB::transaction(function () use ($payment, $receivedMinor, $transactionReference, $provider, $verifier, $bankReference, $payload) {
            // Lock order first, then payment: the same order everywhere, so no deadlocks.
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PaymentRecordStatus::Paid) {
                return $locked; // idempotent: a repeat delivery or a double click changes nothing
            }

            PaymentTransaction::create([
                'payment_id' => $locked->id,
                'type' => $provider === 'bank' ? 'bank_credit' : 'charge',
                'provider' => $provider,
                'transaction_reference' => $transactionReference,
                'status' => 'succeeded',
                'amount_minor' => $receivedMinor,
                'currency' => $locked->currency,
                'payload' => $payload ?: null,
                'occurred_at' => now(),
            ]);

            $locked->update([
                'status' => PaymentRecordStatus::Paid,
                'received_minor' => $receivedMinor,
                'paid_at' => now(),
                'verified_by' => $verifier?->id,
                'verified_at' => $verifier ? now() : null,
                'bank_reference' => $bankReference ?? $locked->bank_reference,
                'failure_reason' => null,
            ]);

            $locked->proofs()->where('status', 'submitted')->update(['status' => 'accepted']);

            $afterCancellation = $order->status === OrderStatus::Cancelled;

            $order = $this->sync->sync($order);

            if ($afterCancellation) {
                // Money arrived for an order that was already cancelled. Keep it visible for a refund.
                $order->history()->create([
                    'from_status' => OrderStatus::Cancelled->value,
                    'to_status' => OrderStatus::Cancelled->value,
                    'note' => 'Payment received after cancellation: refund required',
                ]);
            }

            if (PaymentPlan::netPaidMinor($order) >= $order->total_minor && ! $afterCancellation) {
                $this->invoices->handle($order);
            }

            PaymentConfirmed::dispatch($locked);

            return $locked;
        });
    }
}
