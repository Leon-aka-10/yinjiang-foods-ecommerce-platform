<?php

namespace App\Domain\Quotations\Actions;

use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Events\QuotationSent;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\Quotations\Services\QuotationLocks;
use App\Domain\RFQ\Enums\RfqStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SendQuotation
{
    /** Validates the commercial rules, then freezes the version and makes it visible to the customer. */
    public function handle(Quotation $quotation, User $staff): Quotation
    {
        return DB::transaction(function () use ($quotation, $staff) {
            [$rfq, $locked] = QuotationLocks::forQuotation($quotation->id);

            if ($locked->status !== QuotationStatus::Draft) {
                throw new QuotationException('Only a draft quotation can be sent.');
            }

            $items = $locked->items()->with('variant')->get();

            if ($items->isEmpty()) {
                throw new QuotationException('A quotation needs at least one item.');
            }

            foreach ($items as $item) {
                if ($item->unit_price_minor <= 0) {
                    throw new QuotationException("Item {$item->sku_snapshot} has no price.");
                }

                if ($item->variant && $item->quantity < $item->variant->moq) {
                    throw new QuotationException(
                        "Item {$item->sku_snapshot}: quantity {$item->quantity} is below the minimum order quantity of {$item->variant->moq}."
                    );
                }
            }

            if (! $locked->valid_until || $locked->valid_until->lt(today())) {
                throw new QuotationException('Set a validity date that is today or later.');
            }

            if ($locked->total_minor <= 0) {
                throw new QuotationException('The total must be greater than zero.');
            }

            $locked->update(['status' => QuotationStatus::Sent, 'sent_at' => now()]);

            // Earlier versions stay on record, marked as replaced by this one.
            Quotation::where('rfq_id', $rfq->id)
                ->where('number', $locked->number)
                ->where('version', '<', $locked->version)
                ->whereIn('status', [
                    QuotationStatus::Sent->value,
                    QuotationStatus::RevisionRequested->value,
                    QuotationStatus::Rejected->value,
                    QuotationStatus::Expired->value,
                ])
                ->update(['status' => QuotationStatus::Superseded->value]);

            $rfq->update(['status' => RfqStatus::Quoted]);

            $locked->events()->create(['user_id' => $staff->id, 'event_type' => 'sent']);
            $rfq->events()->create(['user_id' => $staff->id, 'event_type' => 'quotation_sent', 'note' => $locked->label()]);

            QuotationSent::dispatch($locked);

            return $locked;
        });
    }
}
