<?php

namespace App\Listeners;

use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Events\QuotationSent;
use App\Domain\Quotations\Services\QuotationPdf;
use App\Mail\QuotationSentMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class HandleQuotationSent implements ShouldQueue
{
    public int $tries = 3;

    public function handle(QuotationSent $event): void
    {
        $quotation = $event->quotation->fresh(['rfq.user', 'items']);

        if (! $quotation || $quotation->status !== QuotationStatus::Sent) {
            return; // superseded, answered or expired before the job ran
        }

        // The file stored here is the exact PDF the customer receives and may later download.
        app(QuotationPdf::class)->store($quotation);

        $locale = $quotation->rfq->user->preference?->locale ?? config('commerce.default_locale');

        Mail::to($quotation->rfq->contact_email)
            ->locale($locale)
            ->send(new QuotationSentMail($quotation->fresh(['rfq'])));

        $quotation->events()->create([
            'event_type' => 'emailed',
            'metadata' => ['to' => $quotation->rfq->contact_email],
        ]);
    }
}
