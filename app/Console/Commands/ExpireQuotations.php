<?php

namespace App\Console\Commands;

use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\Quotations\Services\QuotationLocks;
use App\Domain\RFQ\Enums\RfqStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireQuotations extends Command
{
    protected $signature = 'quotations:expire';

    protected $description = 'Mark sent quotations whose validity date has passed as expired';

    public function handle(): int
    {
        $expired = 0;

        $ids = Quotation::where('status', QuotationStatus::Sent->value)
            ->whereDate('valid_until', '<', now()->toDateString())
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$expired) {
                [$rfq, $quotation] = QuotationLocks::forQuotation($id);

                if ($quotation->status !== QuotationStatus::Sent || ! $quotation->hasExpired()) {
                    return;
                }

                $quotation->update(['status' => QuotationStatus::Expired, 'expired_at' => now()]);
                $quotation->events()->create(['event_type' => 'expired']);

                if ($rfq->status === RfqStatus::Quoted) {
                    $rfq->update(['status' => RfqStatus::Expired]);
                    $rfq->events()->create(['event_type' => 'quotation_expired', 'note' => $quotation->label()]);
                }

                $expired++;
            });
        }

        $this->info("Expired {$expired} quotation(s).");

        return self::SUCCESS;
    }
}
