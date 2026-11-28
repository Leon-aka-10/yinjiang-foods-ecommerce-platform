<?php

namespace App\Domain\Shipping\Events;

use App\Domain\Shipping\Models\Shipment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShipmentUpdated implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    /** @param string $kind shipped | in_transit | delivered | exception */
    public function __construct(public Shipment $shipment, public string $kind) {}
}
