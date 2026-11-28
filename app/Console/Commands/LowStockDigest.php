<?php

namespace App\Console\Commands;

use App\Domain\Inventory\Models\Inventory;
use App\Models\User;
use App\Notifications\LowStockDigestNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class LowStockDigest extends Command
{
    protected $signature = 'inventory:low-stock-digest';

    protected $description = 'Email inventory staff a list of active variants at or below their low-stock threshold';

    public function handle(): int
    {
        $rows = Inventory::query()
            ->with('variant.product.translations')
            ->whereRaw('quantity_on_hand - quantity_reserved <= low_stock_threshold')
            ->whereHas('variant', fn ($q) => $q->where('is_active', true)->whereHas('product', fn ($p) => $p->active()))
            ->get()
            ->filter(fn (Inventory $row) => $row->variant?->product);

        if ($rows->isEmpty()) {
            $this->info('Nothing is low on stock.');

            return self::SUCCESS;
        }

        $items = $rows->map(fn (Inventory $row) => [
            'sku' => $row->variant->sku,
            'name' => $row->variant->product->translations->firstWhere('locale', 'en')?->name ?? $row->variant->product->sku,
            'available' => $row->available(),
            'threshold' => $row->low_stock_threshold,
        ])->sortBy('available')->take(100)->values()->all();

        Notification::send(User::permission('inventory.manage')->get(), new LowStockDigestNotification($items, $rows->count()));

        $this->info("Low-stock digest sent for {$rows->count()} item(s).");

        return self::SUCCESS;
    }
}
