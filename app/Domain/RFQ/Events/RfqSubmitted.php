<?php

namespace App\Domain\RFQ\Events;

use App\Domain\RFQ\Models\Rfq;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Dispatched after commit. Phase 6 hangs the "new RFQ" email to sales staff on this. */
class RfqSubmitted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Rfq $rfq) {}
}
