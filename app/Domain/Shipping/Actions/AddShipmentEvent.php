<?php

namespace App\Domain\Shipping\Actions;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Domain\Shipping\Events\ShipmentUpdated;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Domain\Shipping\Models\Shipment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class AddShipmentEvent
{
    /** Manual carrier tracking: no carrier API in the MVP. Allowed next statuses by current status. */
    private const ALLOWED = [
        'shipped' => ['in_transit', 'delivered', 'exception'],
        'in_transit' => ['in_transit', 'delivered', 'exception'],
        'exception' => ['in_transit', 'delivered', 'exception'],
    ];

    public function handle(Shipment $shipment, ShipmentStatus $to, ?string $description, ?CarbonInterface $occurredAt, User $staff): Shipment
    {
        return DB::transaction(function () use ($shipment, $to, $description, $occurredAt, $staff) {
            $order = Order::whereKey($shipment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if (! in_array($to->value, self::ALLOWED[$locked->status->value] ?? [], true)) {
                throw new FulfilmentException("A {$locked->status->value} shipment cannot move to {$to->value}.");
            }

            $at = $occurredAt ?? now();

            $locked->update([
                'status' => $to,
                'delivered_at' => $to === ShipmentStatus::Delivered ? $at : $locked->delivered_at,
            ]);

            $locked->events()->create([
                'user_id' => $staff->id,
                'status' => $to->value,
                'description' => $description ?: null,
                'occurred_at' => $at,
            ]);

            if ($to === ShipmentStatus::Delivered && $order->status === OrderStatus::Shipped) {
                $undelivered = $order->shipments()
                    ->whereNotIn('status', [ShipmentStatus::Delivered->value, ShipmentStatus::Cancelled->value])
                    ->exists();

                if (! $undelivered) {
                    $order->update(['status' => OrderStatus::Delivered]);
                    $order->history()->create([
                        'from_status' => OrderStatus::Shipped->value,
                        'to_status' => OrderStatus::Delivered->value,
                        'note' => 'All shipments delivered',
                        'user_id' => $staff->id,
                    ]);
                }
            }

            ShipmentUpdated::dispatch($locked, $to->value);

            return $locked;
        });
    }
}
