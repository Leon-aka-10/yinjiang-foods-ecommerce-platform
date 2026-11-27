<?php

namespace App\Domain\Shipping\Services;

use App\Domain\Shipping\Models\ShippingZone;
use App\Support\Money;

final readonly class ShippingQuote
{
    public function __construct(
        public Money $amount,
        public ShippingZone $zone,
    ) {}
}
