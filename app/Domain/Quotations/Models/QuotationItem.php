<?php

namespace App\Domain\Quotations\Models;

use App\Domain\Catalog\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $fillable = [
        'quotation_id', 'rfq_item_id', 'variant_id', 'sku_snapshot', 'name_snapshot', 'name_snapshot_zh',
        'packaging_snapshot', 'description', 'quantity', 'unit_price_minor', 'line_total_minor',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed();
    }

    public function unitPrice(): Money
    {
        return $this->quotation->money($this->unit_price_minor);
    }

    public function lineTotal(): Money
    {
        return $this->quotation->money($this->line_total_minor);
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'zh_CN' && $this->name_snapshot_zh
            ? $this->name_snapshot_zh
            : $this->name_snapshot;
    }
}
