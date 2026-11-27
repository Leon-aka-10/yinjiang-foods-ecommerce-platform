<?php

namespace App\Domain\Quotations\Actions;

use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\Quotations\Services\QuotationLocks;
use App\Domain\RFQ\Enums\RfqStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReviseQuotation
{
    /** Creates version N+1 as a draft copy. The version being revised is never modified. */
    public function handle(Quotation $from, User $staff, ?string $notes = null): Quotation
    {
        return DB::transaction(function () use ($from, $staff, $notes) {
            [$rfq, $source] = QuotationLocks::forQuotation($from->id);

            $latest = (int) Quotation::where('rfq_id', $rfq->id)->where('number', $source->number)->max('version');

            if ($source->version !== $latest) {
                throw new QuotationException('Only the latest version can be revised.');
            }

            $revisable = [
                QuotationStatus::Sent,
                QuotationStatus::RevisionRequested,
                QuotationStatus::Rejected,
                QuotationStatus::Expired,
            ];

            if (! in_array($source->status, $revisable, true)) {
                throw new QuotationException('This version cannot be revised.');
            }

            if (Quotation::where('rfq_id', $rfq->id)->where('status', QuotationStatus::Draft->value)->exists()) {
                throw new QuotationException('A draft already exists for this RFQ. Finish or send it first.');
            }

            $new = $source->replicate([
                'public_id', 'status', 'version', 'supersedes_id', 'sent_at', 'responded_at', 'expired_at',
                'response_note', 'pdf_path', 'revision_notes', 'valid_until', 'prepared_by',
            ]);

            $new->version = $source->version + 1;
            $new->status = QuotationStatus::Draft;
            $new->supersedes_id = $source->id;
            $new->revision_notes = $notes ?: $source->response_note;
            $new->valid_until = today()->addDays(config('commerce.quotation.default_validity_days'));
            $new->prepared_by = $staff->id;
            $new->save();

            foreach ($source->items as $item) {
                $new->items()->save($item->replicate(['quotation_id']));
            }

            $new->events()->create([
                'user_id' => $staff->id,
                'event_type' => 'revised',
                'note' => $new->revision_notes,
                'metadata' => ['from_version' => $source->version],
            ]);

            $rfq->update(['status' => RfqStatus::InReview]);
            $rfq->events()->create(['user_id' => $staff->id, 'event_type' => 'quotation_revision_started', 'note' => $new->label()]);

            return $new;
        });
    }
}
