<?php

namespace App\Domain\Shipping\Services;

use App\Domain\Orders\Models\Order;
use App\Domain\Shipping\Models\ShipmentItem;

final class OrderFulfilment
{
    /** @return array<int,int> order_item_id => quantity on non-cancelled shipments (including ones still preparing) */
    public static function allocated(Order $order): array
    {
        return self::sum($order, shippedOnly: false);
    }

    /** @return array<int,int> order_item_id => quantity that has actually left the warehouse */
    public static function shipped(Order $order): array
    {
        return self::sum($order, shippedOnly: true);
    }

    public static function fullyShipped(Order $order): bool
    {
        $items = $order->items()->get();
        $shipped = self::shipped($order);

        foreach ($items as $item) {
            if (($shipped[$item->id] ?? 0) < $item->quantity) {
                return false;
            }
        }

        return $items->isNotEmpty();
    }

    private static function sum(Order $order, bool $shippedOnly): array
    {
        $query = ShipmentItem::query()
            ->join('shipments', 'shipments.id', '=', 'shipment_items.shipment_id')
            ->where('shipments.order_id', $order->id)
            ->where('shipments.status', '!=', 'cancelled');

        if ($shippedOnly) {
            $query->whereNotNull('shipments.shipped_at');
        }

        return $query
            ->groupBy('shipment_items.order_item_id')
            ->selectRaw('shipment_items.order_item_id as oid, SUM(shipment_items.quantity) as qty')
            ->pluck('qty', 'oid')
            ->map(fn ($qty) => (int) $qty)
            ->all();
    }
}
