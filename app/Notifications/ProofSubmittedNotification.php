<?php

namespace App\Notifications;

use App\Domain\Payments\Models\PaymentProof;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProofSubmittedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public PaymentProof $proof) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $payment = $this->proof->payment->loadMissing('order');

        return (new MailMessage)
            ->subject("Bank transfer proof awaiting verification: {$payment->order->reference}")
            ->line("A customer uploaded proof of a {$payment->amount()->format('en')} bank transfer for order {$payment->order->reference}. Check the bank statement before marking it paid.")
            ->action('Open the payment', route('admin.payments.show', $payment));
    }

    public function toArray(object $notifiable): array
    {
        $payment = $this->proof->payment->loadMissing('order');

        return ['title' => "Proof awaiting verification: {$payment->order->reference}", 'url' => route('admin.payments.show', $payment)];
    }
}
