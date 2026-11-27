<?php

namespace App\Domain\RFQ\Models;

use App\Domain\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RfqItem extends Model
{
    protected $fillable = [
        'rfq_id', 'variant_id', 'sku_snapshot', 'name_snapshot', 'name_snapshot_zh',
        'packaging_snapshot', 'quantity', 'requirements',
    ];

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed();
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'zh_CN' && $this->name_snapshot_zh
            ? $this->name_snapshot_zh
            : $this->name_snapshot;
    }
}
