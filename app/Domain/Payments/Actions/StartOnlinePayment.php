<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentMethod;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Gateways\CheckoutSession;
use App\Domain\Payments\Gateways\PaymentGatewayManager;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Services\PaymentGuard;
use App\Domain\Payments\Services\PaymentPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

class StartOnlinePayment
{
    public function __construct(private PaymentGatewayManager $gateways, private MarkPaymentFailed $fail) {}

    /** @return array{0: Payment, 1: CheckoutSession} */
    public function handle(Order $order, User $user): array
    {
        $key = $this->gateways->onlineProviderKey() ?? throw new PaymentException(__('Online payment is not available.'));
        $gateway = $this->gateways->driver($key);

        // 1) Create the payment record under the order lock. No network call while holding locks.
        $payment = DB::transaction(function () use ($order, $user, $key) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            PaymentGuard::assertPayable($locked, $user);

            if (Payment::where('order_id', $locked->id)->where('status', PaymentRecordStatus::Processing->value)->exists()) {
                throw new PaymentException(__('A payment is already being processed.'));
            }

            // Earlier unfinished online attempts are abandoned in favour of this one.
            Payment::where('order_id', $locked->id)
                ->where('method', PaymentMethod::Online->value)
                ->where('status', PaymentRecordStatus::Pending->value)
                ->update(['status' => PaymentRecordStatus::Cancelled->value, 'failure_reason' => 'superseded']);

            $amount = PaymentPlan::dueNowMinor($locked);

            return Payment::create([
                'order_id' => $locked->id,
                'method' => PaymentMethod::Online,
                'provider' => $key,
                'kind' => PaymentPlan::kindFor($locked, $amount),
                'status' => PaymentRecordStatus::Pending,
                'currency' => $locked->currency,
                'currency_precision' => $locked->currency_precision,
                'amount_minor' => $amount,
                'expires_at' => now()->addMinutes(config('payments.checkout_window_minutes')),
            ]);
        });

        // 2) Ask the provider for a hosted checkout. Failure leaves a failed record, never a paid one.
        try {
            $session = $gateway->createCheckout($payment, $order);
        } catch (Throwable $e) {
            $this->fail->handle($payment, 'could not create checkout');

            throw $e instanceof PaymentException ? $e : new PaymentException(__('We could not start the online payment. Please try again or use bank transfer.'));
        }

        // 3) Store the provider reference and keep the stock held until the checkout link has expired.
        DB::transaction(function () use ($payment, $session, $order) {
            $payment->update(['provider_reference' => $session->reference, 'expires_at' => $session->expiresAt]);

            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->reservation_expires_at) {
                $holdUntil = $session->expiresAt->copy()->addMinutes(config('payments.reservation_buffer_minutes'));

                if ($holdUntil->gt($locked->reservation_expires_at)) {
                    $locked->update(['reservation_expires_at' => $holdUntil]);
                }
            }
        });

        return [$payment->refresh(), $session];
    }
}
