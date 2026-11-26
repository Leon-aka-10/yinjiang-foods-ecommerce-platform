<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Enums\PurchaseMode;
use App\Support\Concerns\HasPublicId;
use App\Support\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasPublicId, HasTranslations, SoftDeletes;

    protected $fillable = [
        'sku', 'brand', 'category_id', 'status', 'purchase_mode', 'net_weight_grams',
        'packaging_type', 'shelf_life_days', 'country_of_origin',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'purchase_mode' => PurchaseMode::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ProductTranslation::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', ProductStatus::Active);
    }

    public function scopeRetailPurchasable(Builder $q): Builder
    {
        return $q->active()->whereIn('purchase_mode', [PurchaseMode::Retail, PurchaseMode::Both]);
    }
}
