<?php

namespace App\Notifications;

use App\Domain\RFQ\Models\Rfq;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Staff alert (English). Email plus the in-app inbox. */
class NewRfqNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Rfq $rfq) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New RFQ {$this->rfq->reference} from {$this->rfq->company_name}")
            ->line("{$this->rfq->company_name} requested a quotation for {$this->rfq->items()->count()} item(s), destination {$this->rfq->destination_country}.")
            ->action('Open the RFQ', route('admin.rfqs.show', $this->rfq));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => "New RFQ {$this->rfq->reference} from {$this->rfq->company_name}", 'url' => route('admin.rfqs.show', $this->rfq)];
    }
}
