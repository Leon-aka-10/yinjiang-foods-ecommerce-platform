<?php

namespace App\Domain\Quotations\Events;

use App\Domain\Quotations\Models\Quotation;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** The customer accepted, rejected or asked for changes. Phase 6 notifies sales staff from this. */
class QuotationResponded implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Quotation $quotation, public string $decision) {}
}
