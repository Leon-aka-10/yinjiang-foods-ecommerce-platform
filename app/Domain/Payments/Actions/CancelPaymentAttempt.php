<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Models\Payment;
use App\Models\User;

class CancelPaymentAttempt
{
    public function __construct(private MarkPaymentFailed $fail) {}

    /** The customer abandons a payment that is still waiting for money. A processing proof cannot be withdrawn. */
    public function handle(Payment $payment, User $user): void
    {
        $order = Order::findOrFail($payment->order_id);

        if ($order->user_id !== $user->id || $payment->status !== PaymentRecordStatus::Pending) {
            throw new PaymentException(__('This order cannot be paid right now.'));
        }

        $this->fail->handle($payment, 'cancelled by customer', PaymentRecordStatus::Cancelled);
    }
}
