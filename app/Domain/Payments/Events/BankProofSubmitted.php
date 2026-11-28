<?php

namespace App\Domain\Payments\Events;

use App\Domain\Payments\Models\PaymentProof;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BankProofSubmitted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public PaymentProof $proof) {}
}
