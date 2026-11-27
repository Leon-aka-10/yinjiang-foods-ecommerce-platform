<?php

namespace App\Domain\Quotations\Actions;

use App\Domain\Catalog\Enums\PriceType;
use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\RFQ\Enums\RfqStatus;
use App\Domain\RFQ\Models\Rfq;
use App\Models\User;
use App\Support\ReferenceGenerator;
use Illuminate\Support\Facades\DB;

class CreateQuotationFromRfq
{
    /** Builds version 1 as a draft, pre-filled from the RFQ and the catalogue wholesale prices. */
    public function handle(Rfq $rfq, User $staff): Quotation
    {
        return DB::transaction(function () use ($rfq, $staff) {
            $rfq = Rfq::whereKey($rfq->id)->lockForUpdate()->firstOrFail();

            if (! in_array($rfq->status, [RfqStatus::Submitted, RfqStatus::InReview], true)) {
                throw new QuotationException('Only open RFQs can be quoted.');
            }

            if ($rfq->quotations()->exists()) {
                throw new QuotationException('A quotation already exists for this RFQ. Revise it instead.');
            }

            $currency = $rfq->preferred_currency;

            $quotation = Quotation::create([
                'rfq_id' => $rfq->id,
                'number' => ReferenceGenerator::make('QUO', Quotation::class, 'number'),
                'version' => 1,
                'status' => QuotationStatus::Draft,
                'currency' => $currency,
                'currency_precision' => config("commerce.currencies.$currency"),
                'incoterm' => $rfq->incoterm,
                'valid_until' => today()->addDays(config('commerce.quotation.default_validity_days')),
                'prepared_by' => $staff->id,
            ]);

            $subtotal = 0;

            foreach ($rfq->items()->with('variant.prices')->get() as $item) {
                // Suggested price only: the catalogue wholesale price in this currency, or 0 for staff to fill in.
                $unit = $item->variant?->priceFor($currency, PriceType::Wholesale)?->amountMinor ?? 0;
                $line = $unit * $item->quantity;
                $subtotal += $line;

                $quotation->items()->create([
                    'rfq_item_id' => $item->id,
                    'variant_id' => $item->variant_id,
                    'sku_snapshot' => $item->sku_snapshot,
                    'name_snapshot' => $item->name_snapshot,
                    'name_snapshot_zh' => $item->name_snapshot_zh,
                    'packaging_snapshot' => $item->packaging_snapshot,
                    'quantity' => $item->quantity,
                    'unit_price_minor' => $unit,
                    'line_total_minor' => $line,
                ]);
            }

            $quotation->update(['subtotal_minor' => $subtotal, 'total_minor' => $subtotal]);
            $quotation->events()->create(['user_id' => $staff->id, 'event_type' => 'created']);

            $rfq->update(['status' => RfqStatus::InReview, 'assigned_to' => $rfq->assigned_to ?? $staff->id]);
            $rfq->events()->create(['user_id' => $staff->id, 'event_type' => 'quotation_started', 'note' => $quotation->label()]);

            return $quotation;
        });
    }
}
