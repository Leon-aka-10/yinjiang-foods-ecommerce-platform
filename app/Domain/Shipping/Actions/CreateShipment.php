<?php

namespace App\Domain\Shipping\Actions;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Domain\Shipping\Models\Shipment;
use App\Domain\Shipping\Services\OrderFulfilment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateShipment
{
    /**
     * Plans a shipment (status "preparing"). Nothing leaves stock until it is marked shipped.
     *
     * @param array<int,int|string> $quantities order_item_id => quantity to put on this shipment
     */
    public function handle(Order $order, array $quantities, ?string $carrier, ?string $tracking, ?string $notes, User $staff, ?string $trackingUrl = null): Shipment
    {
        return DB::transaction(function () use ($order, $quantities, $carrier, $tracking, $notes, $staff, $trackingUrl) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Processing) {
                throw new FulfilmentException('Only orders that are in processing (payment received) can be shipped.');
            }

            $items = $locked->items()->get()->keyBy('id');
            $allocated = OrderFulfilment::allocated($locked);
            $lines = [];

            foreach ($quantities as $orderItemId => $quantity) {
                $quantity = (int) $quantity;

                if ($quantity <= 0) {
                    continue;
                }

                $item = $items->get((int) $orderItemId) ?? throw new FulfilmentException('Unknown order item.');
                $remaining = $item->quantity - ($allocated[$item->id] ?? 0);

                if ($quantity > $remaining) {
                    throw new FulfilmentException("{$item->sku_snapshot}: only {$remaining} left to ship.");
                }

                $lines[$item->id] = $quantity;
            }

            if ($lines === []) {
                throw new FulfilmentException('Choose at least one item to ship.');
            }

            $shipment = Shipment::create([
                'order_id' => $locked->id,
                'status' => ShipmentStatus::Preparing,
                'carrier' => $carrier ?: null,
                'tracking_number' => $tracking ?: null,
                'tracking_url' => $trackingUrl ?: null,
                'notes' => $notes ?: null,
                'created_by' => $staff->id,
            ]);

            foreach ($lines as $orderItemId => $quantity) {
                $shipment->items()->create(['order_item_id' => $orderItemId, 'quantity' => $quantity]);
            }

            $shipment->events()->create([
                'user_id' => $staff->id,
                'status' => ShipmentStatus::Preparing->value,
                'description' => 'Shipment prepared',
                'occurred_at' => now(),
            ]);

            return $shipment;
        });
    }
}
