<?php

namespace App\Domain\Quotations\Actions;

use App\Domain\Orders\Actions\ConvertQuotationToOrder;
use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Events\QuotationResponded;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\Quotations\Services\QuotationLocks;
use App\Domain\RFQ\Enums\RfqStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RespondToQuotation
{
    public const ACCEPT = 'accept';
    public const REJECT = 'reject';
    public const REVISE = 'revise';

    public function __construct(private ConvertQuotationToOrder $convert) {}

    public function handle(Quotation $quotation, User $customer, string $decision, ?string $note = null): Quotation
    {
        return DB::transaction(function () use ($quotation, $customer, $decision, $note) {
            [$rfq, $locked] = QuotationLocks::forQuotation($quotation->id);

            if ($rfq->user_id !== $customer->id) {
                throw new QuotationException(__('This quotation is not available.'));
            }

            // Re-checked under the lock: a double click or a late answer cannot apply twice.
            if ($locked->status !== QuotationStatus::Sent) {
                throw new QuotationException(__('This quotation can no longer be answered.'));
            }

            if ($locked->hasExpired()) {
                throw new QuotationException(__('This quotation has expired.'));
            }

            $note = filled($note) ? trim($note) : null;

            [$status, $rfqStatus, $event] = match ($decision) {
                self::ACCEPT => [QuotationStatus::Accepted, RfqStatus::Accepted, 'accepted'],
                self::REJECT => [QuotationStatus::Rejected, RfqStatus::Rejected, 'rejected'],
                self::REVISE => [QuotationStatus::RevisionRequested, RfqStatus::InReview, 'revision_requested'],
                default => throw new QuotationException('Unknown decision.'),
            };

            if ($decision === self::REVISE && $note === null) {
                throw new QuotationException(__('Please describe the changes you need.'));
            }

            $locked->update(['status' => $status, 'responded_at' => now(), 'response_note' => $note]);
            $rfq->update(['status' => $rfqStatus]);

            $locked->events()->create(['user_id' => $customer->id, 'event_type' => $event, 'note' => $note]);
            $rfq->events()->create(['user_id' => $customer->id, 'event_type' => 'quotation_' . $event, 'note' => $locked->label()]);

            if ($decision === self::ACCEPT) {
                // Same transaction: acceptance and order creation succeed or fail together.
                $this->convert->handle($locked->load('rfq.user', 'items'));
            }

            QuotationResponded::dispatch($locked, $decision);

            return $locked;
        });
    }
}
