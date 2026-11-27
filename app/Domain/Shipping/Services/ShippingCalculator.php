<?php

namespace App\Domain\Shipping\Services;

use App\Domain\Shipping\Models\ShippingZone;
use App\Domain\Shipping\Models\ShippingZoneCountry;

class ShippingCalculator
{
    /** @return string[] ISO codes of every country we ship to (active zones only) */
    public function shippableCountries(): array
    {
        return ShippingZoneCountry::query()
            ->whereHas('zone', fn ($q) => $q->where('is_active', true))
            ->pluck('country_code')
            ->all();
    }

    /** Flat zone rate in the ORDER currency, or null when we cannot ship there in that currency. */
    public function quote(string $countryCode, string $currency): ?ShippingQuote
    {
        $zone = ShippingZone::query()
            ->where('is_active', true)
            ->whereHas('countries', fn ($q) => $q->where('country_code', strtoupper($countryCode)))
            ->with('rates')
            ->first();

        if (! $zone) {
            return null;
        }

        $amount = $zone->rateFor($currency);

        return $amount ? new ShippingQuote($amount, $zone) : null;
    }
}
