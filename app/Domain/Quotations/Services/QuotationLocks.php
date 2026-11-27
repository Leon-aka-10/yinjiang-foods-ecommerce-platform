<?php

namespace App\Domain\Quotations\Services;

use App\Domain\Quotations\Models\Quotation;
use App\Domain\RFQ\Models\Rfq;

final class QuotationLocks
{
    /**
     * Lock order rule for the whole module: RFQ first, then quotation.
     *
     * @return array{0: Rfq, 1: Quotation}
     */
    public static function forQuotation(int $quotationId): array
    {
        $rfqId = Quotation::whereKey($quotationId)->value('rfq_id');
        abort_if($rfqId === null, 404);

        $rfq = Rfq::whereKey($rfqId)->lockForUpdate()->firstOrFail();
        $quotation = Quotation::whereKey($quotationId)->lockForUpdate()->firstOrFail();

        return [$rfq, $quotation];
    }
}
