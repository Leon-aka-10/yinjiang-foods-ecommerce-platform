<?php

namespace App\Domain\Orders\Models;

use App\Domain\Catalog\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'variant_id', 'warehouse_id', 'sku_snapshot', 'name_snapshot', 'name_snapshot_zh',
        'packaging_snapshot', 'quantity', 'unit_price_minor', 'line_total_minor',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed();
    }

    public function unitPrice(): Money
    {
        return $this->order->money($this->unit_price_minor);
    }

    public function lineTotal(): Money
    {
        return $this->order->money($this->line_total_minor);
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'zh_CN' && $this->name_snapshot_zh
            ? $this->name_snapshot_zh
            : $this->name_snapshot;
    }
}
