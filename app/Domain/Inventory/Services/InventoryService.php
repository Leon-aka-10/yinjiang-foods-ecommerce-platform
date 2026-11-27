<?php

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Orders\Models\Order;

/**
 * Stock reservation. Every method here must run inside a DB transaction opened by the caller,
 * because the row locks (SELECT ... FOR UPDATE) last until that transaction ends.
 */
class InventoryService
{
    /**
     * @param array<int,int> $quantities variant_id => quantity
     * @return array<int,int> variant_id => warehouse_id that holds the reservation
     */
    public function reserve(Order $order, array $quantities): array
    {
        // Lock in ascending variant order so two checkouts can never wait on each other in a cycle.
        ksort($quantities);

        $assigned = [];

        foreach ($quantities as $variantId => $quantity) {
            $rows = Inventory::where('variant_id', $variantId)
                ->orderBy('warehouse_id')
                ->lockForUpdate()
                ->get();

            $row = $rows->first(fn (Inventory $r) => $r->available() >= $quantity);

            if (! $row) {
                throw new InsufficientStockException(
                    (int) $variantId,
                    (int) $quantity,
                    (int) $rows->sum(fn (Inventory $r) => $r->available()),
                );
            }

            $row->increment('quantity_reserved', $quantity);

            InventoryMovement::create([
                'variant_id' => $variantId,
                'warehouse_id' => $row->warehouse_id,
                'movement_type' => MovementType::Reservation,
                'quantity' => $quantity,
                'reference_type' => $order->getMorphClass(),
                'reference_id' => $order->id,
                'note' => "Reserved for {$order->reference}",
            ]);

            $assigned[$variantId] = $row->warehouse_id;
        }

        return $assigned;
    }

    /** Give back everything an order still holds. The caller guarantees this runs once per order. */
    public function releaseForOrder(Order $order): void
    {
        $items = $order->items()
            ->whereNotNull('variant_id')
            ->whereNotNull('warehouse_id')
            ->orderBy('variant_id')
            ->get();

        foreach ($items as $item) {
            $row = Inventory::where('variant_id', $item->variant_id)
                ->where('warehouse_id', $item->warehouse_id)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                continue;
            }

            $release = min($item->quantity, $row->quantity_reserved);

            if ($release > 0) {
                $row->decrement('quantity_reserved', $release);
            }

            InventoryMovement::create([
                'variant_id' => $item->variant_id,
                'warehouse_id' => $item->warehouse_id,
                'movement_type' => MovementType::Release,
                'quantity' => -$release,
                'reference_type' => $order->getMorphClass(),
                'reference_id' => $order->id,
                'note' => "Released from {$order->reference}",
            ]);
        }
    }
}
