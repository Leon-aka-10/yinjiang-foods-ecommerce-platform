<?php

namespace App\Notifications;

use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Services\PaymentPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $payment = $this->payment->loadMissing('order.user');
        $order = $payment->order;
        $outstanding = $order->money(PaymentPlan::outstandingMinor($order));

        $mail = (new MailMessage)
            ->subject(__('Payment received for order :ref', ['ref' => $order->reference]))
            ->greeting(__('Hello :name,', ['name' => $order->user?->name ?? '']))
            ->line(__('We have received your payment of :amount.', ['amount' => ($payment->received() ?? $payment->amount())->format()]));

        $mail->line($outstanding->isZero()
            ? __('Your order is fully paid. Your invoice is available in your account.')
            : __('Remaining balance: :amount.', ['amount' => $outstanding->format()]));

        return $mail->action(__('View your order'), route('account.orders.show', $order));
    }
}
