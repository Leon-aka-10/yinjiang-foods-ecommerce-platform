<?php

namespace App\Domain\Cart\Services;

use App\Support\Money;

final readonly class CartQuote
{
    /** @param CartLine[] $lines */
    public function __construct(
        public string $currency,
        public string $preferredCurrency,
        public array $lines,
        public Money $subtotal,
        public bool $checkoutReady,
    ) {}

    public function usesFallbackCurrency(): bool
    {
        return $this->currency !== $this->preferredCurrency;
    }
}
