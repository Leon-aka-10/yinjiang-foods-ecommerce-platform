<?php

namespace App\Domain\RFQ\Actions;

use App\Domain\RFQ\Enums\RfqStatus;
use App\Domain\RFQ\Models\Rfq;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelRfq
{
    /** @return bool true if cancelled now; false if it was no longer cancellable */
    public function handle(Rfq $rfq, User $actor): bool
    {
        return DB::transaction(function () use ($rfq, $actor) {
            $locked = Rfq::whereKey($rfq->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isCancellable()) {
                return false;
            }

            $from = $locked->status->value;
            $locked->update(['status' => RfqStatus::Cancelled]);
            $locked->events()->create([
                'user_id' => $actor->id,
                'event_type' => 'cancelled',
                'metadata' => ['from' => $from],
            ]);

            return true;
        });
    }
}
