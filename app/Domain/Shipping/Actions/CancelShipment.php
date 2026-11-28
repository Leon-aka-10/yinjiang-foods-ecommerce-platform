<?php

namespace App\Domain\Shipping\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Domain\Shipping\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelShipment
{
    /** Only a shipment that has not left the warehouse can be cancelled. */
    public function handle(Shipment $shipment, User $staff): Shipment
    {
        return DB::transaction(function () use ($shipment, $staff) {
            Order::whereKey($shipment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ShipmentStatus::Preparing) {
                throw new FulfilmentException('Only a shipment that is still being prepared can be cancelled.');
            }

            $locked->update(['status' => ShipmentStatus::Cancelled]);
            $locked->events()->create([
                'user_id' => $staff->id,
                'status' => ShipmentStatus::Cancelled->value,
                'description' => 'Shipment cancelled',
                'occurred_at' => now(),
            ]);

            return $locked;
        });
    }
}
