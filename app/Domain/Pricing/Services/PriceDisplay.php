<?php

namespace App\Domain\Pricing\Services;

use App\Domain\Catalog\Enums\PriceType;
use App\Domain\Catalog\Models\ProductVariant;
use App\Models\User;
use App\Support\Money;

/**
 * Decides which stored price to show. Returns ['money' => ?Money, 'fallback' => bool].
 * 'fallback' is true when the price is in the default currency because none exists in the visitor's.
 * Never converts between currencies.
 */
class PriceDisplay
{
    public function retail(ProductVariant $variant): array
    {
        return $this->resolve($variant, PriceType::Retail);
    }

    /** Wholesale prices are only visible to approved, active wholesale accounts. */
    public function wholesale(ProductVariant $variant, ?User $user): array
    {
        if (! $user?->canSeeWholesalePrices()) {
            return ['money' => null, 'fallback' => false];
        }

        return $this->resolve($variant, PriceType::Wholesale);
    }

    private function resolve(ProductVariant $variant, PriceType $type): array
    {
        $wanted = CurrentCurrency::code();

        if ($money = $variant->priceFor($wanted, $type)) {
            return ['money' => $money, 'fallback' => false];
        }

        $default = config('commerce.default_currency');
        $money = $wanted !== $default ? $variant->priceFor($default, $type) : null;

        return ['money' => $money, 'fallback' => $money instanceof Money];
    }
}
