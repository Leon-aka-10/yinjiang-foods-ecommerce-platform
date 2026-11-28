<?php

namespace App\Notifications;

use App\Domain\RFQ\Models\Rfq;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RfqReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Rfq $rfq) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('We received your quote request :ref', ['ref' => $this->rfq->reference]))
            ->greeting(__('Hello :name,', ['name' => $this->rfq->contact_name]))
            ->line(__('Thank you for your request. Our sales team will review it and send you a quotation.'))
            ->action(__('View your request'), route('account.rfqs.show', $this->rfq));
    }
}
