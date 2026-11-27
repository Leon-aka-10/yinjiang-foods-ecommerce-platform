<?php

namespace App\Domain\Shipping\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    protected $fillable = ['name', 'delivery_days_min', 'delivery_days_max', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function countries(): HasMany
    {
        return $this->hasMany(ShippingZoneCountry::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }

    public function rateFor(string $currency): ?Money
    {
        $currency = strtoupper($currency);
        $rate = $this->loadMissing('rates')->rates->firstWhere('currency', $currency);

        return $rate ? Money::of($rate->amount_minor, $currency) : null;
    }
}
