<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\PriceType;
use Illuminate\Database\Eloquent\Model;

class ProductPrice extends Model
{
    protected $fillable = ['variant_id', 'currency', 'price_type', 'amount_minor'];

    protected function casts(): array
    {
        return [
            'price_type' => PriceType::class,
            'amount_minor' => 'integer',
        ];
    }
}
