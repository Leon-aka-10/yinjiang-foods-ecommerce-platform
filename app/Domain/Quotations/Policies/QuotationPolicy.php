<?php

namespace App\Domain\Quotations\Policies;

use App\Domain\Quotations\Models\Quotation;
use App\Models\User;

class QuotationPolicy
{
    /** Staff see everything; customers see their own quotations, but never drafts. */
    public function view(User $user, Quotation $quotation): bool
    {
        if ($user->can('rfqs.view')) {
            return true;
        }

        return ! $quotation->isDraft() && $quotation->rfq->user_id === $user->id;
    }

    public function respond(User $user, Quotation $quotation): bool
    {
        return $quotation->rfq->user_id === $user->id && $quotation->isOpenForResponse();
    }

    public function manage(User $user, Quotation $quotation): bool
    {
        return $user->can('quotations.manage');
    }
}
