<?php

namespace App\Http\Controllers;

use App\Domain\Shipping\Models\ShipmentDocument;
use Illuminate\Support\Facades\Storage;

class ShipmentDocumentController extends Controller
{
    /** Staff with order access see every document; the customer sees only those marked visible. */
    public function show(ShipmentDocument $document)
    {
        $user = auth()->user();
        $order = $document->shipment->order;

        $allowed = $user->can('orders.view') || ($order->user_id === $user->id && $document->visible_to_customer);

        abort_unless($allowed, 403);

        return Storage::disk(config('commerce.documents_disk'))->download($document->path, $document->original_name);
    }
}
