<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\PriceType;
use App\Domain\Inventory\Models\Inventory;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id', 'sku', 'packaging_size', 'unit', 'moq', 'units_per_case', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class, 'variant_id');
    }

    public function inventory(): HasMany
    {
        return $this->hasMany(Inventory::class, 'variant_id');
    }

    public function priceFor(string $currency, PriceType $type): ?Money
    {
        $currency = strtoupper($currency);

        $price = $this->loadMissing('prices')->prices
            ->first(fn (ProductPrice $p) => $p->currency === $currency && $p->price_type === $type);

        return $price ? Money::of($price->amount_minor, $price->currency) : null;
    }
}
