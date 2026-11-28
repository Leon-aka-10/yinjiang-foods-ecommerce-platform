<?php

namespace App\Domain\Inventory\Actions;

use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdjustInventory
{
    /**
     * Receive stock (positive) or correct it (positive or negative, reason required).
     * Stock on hand can never go below zero or below what is reserved for orders.
     */
    public function handle(ProductVariant $variant, int $warehouseId, int $delta, bool $isReceipt, string $reason, User $staff): Inventory
    {
        if ($delta === 0) {
            throw new FulfilmentException('The quantity cannot be zero.');
        }

        if ($isReceipt && $delta < 0) {
            throw new FulfilmentException('A stock receipt must be a positive quantity. Use an adjustment to remove stock.');
        }

        if (! $isReceipt && trim($reason) === '') {
            throw new FulfilmentException('A reason is required for a stock adjustment.');
        }

        return DB::transaction(function () use ($variant, $warehouseId, $delta, $isReceipt, $reason, $staff) {
            Inventory::firstOrCreate(
                ['variant_id' => $variant->id, 'warehouse_id' => $warehouseId],
                ['quantity_on_hand' => 0, 'quantity_reserved' => 0, 'low_stock_threshold' => 0],
            );

            $row = Inventory::where('variant_id', $variant->id)->where('warehouse_id', $warehouseId)->lockForUpdate()->firstOrFail();
            $new = $row->quantity_on_hand + $delta;

            if ($new < 0) {
                throw new FulfilmentException('Stock on hand cannot go below zero.');
            }

            if ($new < $row->quantity_reserved) {
                throw new FulfilmentException("Cannot reduce stock below the {$row->quantity_reserved} units reserved for orders.");
            }

            $row->update(['quantity_on_hand' => $new]);

            InventoryMovement::create([
                'variant_id' => $variant->id,
                'warehouse_id' => $warehouseId,
                'movement_type' => $isReceipt ? MovementType::Receipt : MovementType::Adjustment,
                'quantity' => $delta,
                'note' => $reason !== '' ? $reason : 'Stock received',
                'created_by' => $staff->id,
            ]);

            return $row;
        });
    }
}
