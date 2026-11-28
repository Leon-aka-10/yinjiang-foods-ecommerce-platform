<?php

namespace App\Domain\Shipping\Services;

use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Orders\Models\Order;
use App\Domain\Shipping\Models\Shipment;

class ShipStock
{
    /**
     * Take the goods of a shipment out of stock. Call inside a transaction that holds the order lock.
     *
     * @throws InsufficientStockException when a wholesale line has no free stock to ship
     */
    public function consume(Order $order, Shipment $shipment): void
    {
        $items = $shipment->items()->with('orderItem')->get()->sortBy(fn ($i) => $i->orderItem->variant_id);

        foreach ($items as $item) {
            $orderItem = $item->orderItem;

            if (! $orderItem->variant_id) {
                continue;
            }

            // A retail line carries the warehouse its stock was reserved in; a wholesale line carries none.
            $reserved = $orderItem->warehouse_id !== null;

            $rows = Inventory::where('variant_id', $orderItem->variant_id)
                ->when($reserved, fn ($q) => $q->where('warehouse_id', $orderItem->warehouse_id))
                ->orderBy('warehouse_id')
                ->lockForUpdate()
                ->get();

            $row = $reserved
                ? $rows->first(fn (Inventory $r) => $r->quantity_on_hand >= $item->quantity)
                : $rows->first(fn (Inventory $r) => $r->available() >= $item->quantity);

            if (! $row) {
                throw new InsufficientStockException(
                    $orderItem->variant_id,
                    $item->quantity,
                    (int) $rows->sum(fn (Inventory $r) => $reserved ? $r->quantity_on_hand : $r->available()),
                );
            }

            // One UPDATE: reserved never exceeds on hand at any point (the CHECK constraint guards this too).
            $row->update([
                'quantity_on_hand' => $row->quantity_on_hand - $item->quantity,
                'quantity_reserved' => $reserved ? max(0, $row->quantity_reserved - $item->quantity) : $row->quantity_reserved,
            ]);

            InventoryMovement::create([
                'variant_id' => $orderItem->variant_id,
                'warehouse_id' => $row->warehouse_id,
                'movement_type' => MovementType::Sale,
                'quantity' => -$item->quantity,
                'reference_type' => $shipment->getMorphClass(),
                'reference_id' => $shipment->id,
                'note' => "Shipped for {$order->reference}",
            ]);
        }
    }
}
