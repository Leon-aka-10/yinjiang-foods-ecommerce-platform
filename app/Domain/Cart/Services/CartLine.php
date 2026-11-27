<?php

namespace App\Domain\Cart\Services;

use App\Domain\Cart\Models\CartItem;
use App\Domain\Catalog\Models\ProductVariant;
use App\Support\Money;

final readonly class CartLine
{
    /** @param string[] $issues */
    public function __construct(
        public CartItem $item,
        public ?ProductVariant $variant,
        public ?Money $unitPrice,
        public ?Money $lineTotal,
        public int $available,
        public array $issues,
    ) {}

    public function ok(): bool
    {
        return $this->issues === [];
    }
}
