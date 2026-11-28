<?php

namespace App\Notifications;

use App\Domain\Quotations\Models\Quotation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuotationRespondedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Quotation $quotation, public string $decision) {}

    private function title(): string
    {
        $verb = match ($this->decision) {
            'accept' => 'accepted',
            'reject' => 'rejected',
            default => 'asked for changes to',
        };

        return "Customer {$verb} quotation {$this->quotation->label()}";
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title())->line($this->title() . '.');

        if ($this->quotation->response_note) {
            $mail->line('Customer note: ' . $this->quotation->response_note);
        }

        return $mail->action('Open the quotation', route('admin.quotations.show', $this->quotation));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title(), 'url' => route('admin.quotations.show', $this->quotation)];
    }
}
