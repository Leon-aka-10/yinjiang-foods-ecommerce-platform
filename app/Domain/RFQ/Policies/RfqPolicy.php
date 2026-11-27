<?php

namespace App\Domain\RFQ\Policies;

use App\Domain\RFQ\Models\Rfq;
use App\Models\User;

class RfqPolicy
{
    public function view(User $user, Rfq $rfq): bool
    {
        return $rfq->user_id === $user->id || $user->can('rfqs.view');
    }

    public function cancel(User $user, Rfq $rfq): bool
    {
        return $rfq->user_id === $user->id && $rfq->isCancellable();
    }
}
