<?php

namespace App\Domain\Shipping\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    protected $fillable = ['shipping_zone_id', 'currency', 'amount_minor'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }
}
