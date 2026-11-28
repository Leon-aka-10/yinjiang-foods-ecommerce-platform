<?php

namespace App\Domain\Shipping\Actions;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Domain\Shipping\Events\ShipmentUpdated;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Domain\Shipping\Models\Shipment;
use App\Domain\Shipping\Services\OrderFulfilment;
use App\Domain\Shipping\Services\ShipStock;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MarkShipmentShipped
{
    public function __construct(private ShipStock $stock) {}

    public function handle(Shipment $shipment, User $staff, ?string $carrier = null, ?string $tracking = null, ?string $trackingUrl = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $staff, $carrier, $tracking, $trackingUrl) {
            $order = Order::whereKey($shipment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ShipmentStatus::Preparing) {
                throw new FulfilmentException('Only a shipment that is being prepared can be shipped.');
            }

            if ($order->status !== OrderStatus::Processing) {
                throw new FulfilmentException('This order is no longer in processing.');
            }

            if (config('fulfilment.require_full_payment_before_shipping') && $order->payment_status !== PaymentStatus::Paid) {
                throw new FulfilmentException('The order is not fully paid yet.');
            }

            try {
                $this->stock->consume($order, $locked);
            } catch (InsufficientStockException $e) {
                throw new FulfilmentException("Not enough stock to ship (variant {$e->variantId}: need {$e->requested}, have {$e->available}).");
            }

            $locked->update([
                'status' => ShipmentStatus::Shipped,
                'shipped_at' => now(),
                'carrier' => $carrier ?: $locked->carrier,
                'tracking_number' => $tracking ?: $locked->tracking_number,
                'tracking_url' => $trackingUrl ?: $locked->tracking_url,
            ]);

            $locked->events()->create([
                'user_id' => $staff->id,
                'status' => ShipmentStatus::Shipped->value,
                'description' => 'Shipped',
                'occurred_at' => now(),
            ]);

            if (OrderFulfilment::fullyShipped($order)) {
                $order->update(['status' => OrderStatus::Shipped]);
                $order->history()->create([
                    'from_status' => OrderStatus::Processing->value,
                    'to_status' => OrderStatus::Shipped->value,
                    'note' => 'All items shipped',
                    'user_id' => $staff->id,
                ]);
            } else {
                $order->history()->create([
                    'from_status' => $order->status->value,
                    'to_status' => $order->status->value,
                    'note' => 'Partial shipment sent',
                    'user_id' => $staff->id,
                ]);
            }

            ShipmentUpdated::dispatch($locked, 'shipped');

            return $locked;
        });
    }
}
