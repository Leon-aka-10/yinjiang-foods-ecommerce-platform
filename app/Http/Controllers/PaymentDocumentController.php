<?php

namespace App\Http\Controllers;

use App\Domain\Payments\Models\PaymentProof;
use Illuminate\Support\Facades\Storage;

class PaymentDocumentController extends Controller
{
    /** A payment proof is visible to the customer who uploaded it and to finance staff, nobody else. */
    public function proof(PaymentProof $proof)
    {
        $user = auth()->user();
        $isOwner = $proof->payment->order->user_id === $user->id;

        abort_unless($isOwner || $user->can('payments.view'), 403);

        return Storage::disk(config('commerce.documents_disk'))->download($proof->path, $proof->original_name);
    }
}
