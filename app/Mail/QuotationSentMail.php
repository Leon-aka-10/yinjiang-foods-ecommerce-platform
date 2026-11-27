<?php

namespace App\Mail;

use App\Domain\Quotations\Models\Quotation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class QuotationSentMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Quotation $quotation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your quotation :number', ['number' => $this->quotation->label()]));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.quotation-sent',
            with: ['quotation' => $this->quotation, 'url' => route('account.quotations.show', $this->quotation)],
        );
    }

    /** @return Attachment[] */
    public function attachments(): array
    {
        if (! $this->quotation->pdf_path) {
            return [];
        }

        return [
            Attachment::fromStorageDisk(config('commerce.documents_disk'), $this->quotation->pdf_path)
                ->as($this->quotation->label() . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
