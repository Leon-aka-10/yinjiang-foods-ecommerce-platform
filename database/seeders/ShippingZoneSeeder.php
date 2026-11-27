<?php

namespace Database\Seeders;

use App\Domain\Shipping\Models\ShippingZone;
use App\Support\MoneyParser;
use Illuminate\Database\Seeder;

/** PLACEHOLDER zones and rates for development only. The client sets the real ones. */
class ShippingZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            ['Asia-Pacific (dev)', 5, 12, ['SG', 'MY', 'TH', 'VN', 'JP', 'KR', 'AU', 'NZ'], ['USD' => '8.00', 'CNY' => '55.00', 'EUR' => '7.50', 'GBP' => '6.50']],
            ['Europe (dev)', 7, 15, ['GB', 'DE', 'FR', 'NL', 'IT', 'ES'], ['USD' => '15.00', 'CNY' => '105.00', 'EUR' => '14.00', 'GBP' => '12.00']],
            ['North America (dev)', 7, 15, ['US', 'CA'], ['USD' => '18.00', 'CNY' => '125.00', 'EUR' => '16.50', 'GBP' => '14.00']],
        ];

        foreach ($zones as [$name, $min, $max, $countries, $rates]) {
            $zone = ShippingZone::firstOrCreate(
                ['name' => $name],
                ['delivery_days_min' => $min, 'delivery_days_max' => $max, 'is_active' => true],
            );

            foreach ($countries as $code) {
                $zone->countries()->firstOrCreate(['country_code' => $code]);
            }

            foreach ($rates as $currency => $amount) {
                $zone->rates()->updateOrCreate(['currency' => $currency], ['amount_minor' => MoneyParser::toMinor($amount, $currency)]);
            }
        }
    }
}
