<?php

namespace App\Domain\Cart\Services;

use App\Domain\Cart\Models\Cart;
use App\Domain\Catalog\Enums\PriceType;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Pricing\Services\CurrentCurrency;
use App\Support\Money;

/**
 * Server-side pricing of a cart. The browser never supplies a price.
 * Chooses ONE order currency for the whole cart and never converts between currencies.
 */
class CartPricer
{
    public function quote(Cart $cart, ?string $preferredCurrency = null): CartQuote
    {
        $items = $cart->items()
            ->with(['variant.product.translations', 'variant.prices', 'variant.inventory'])
            ->orderBy('id')
            ->get();

        $preferred = $preferredCurrency ?? CurrentCurrency::code();
        $candidates = array_values(array_unique([$preferred, config('commerce.default_currency')]));

        $purchasable = fn (?ProductVariant $v) => $v
            && ! $v->trashed()
            && $v->is_active
            && $v->product
            && $v->product->status === ProductStatus::Active
            && $v->product->purchase_mode->allowsRetail();

        $currency = $candidates[0];

        foreach ($candidates as $candidate) {
            $allPriced = $items
                ->filter(fn ($i) => $purchasable($i->variant))
                ->every(fn ($i) => $i->variant->priceFor($candidate, PriceType::Retail) !== null);

            if ($allPriced) {
                $currency = $candidate;
                break;
            }
        }

        $lines = [];
        $subtotal = Money::of(0, $currency);

        foreach ($items as $item) {
            $variant = $item->variant;
            $issues = [];
            $unit = null;
            $lineTotal = null;
            $available = $variant ? (int) $variant->inventory->sum(fn ($row) => $row->available()) : 0;

            if (! $purchasable($variant)) {
                $issues[] = __('This item is no longer available.');
            } else {
                $unit = $variant->priceFor($currency, PriceType::Retail);

                if (! $unit) {
                    $issues[] = __('Price not available in :currency.', ['currency' => $currency]);
                }

                if ($item->quantity < $variant->moq) {
                    $issues[] = __('Minimum order quantity is :count.', ['count' => $variant->moq]);
                }

                if ($available < 1) {
                    $issues[] = __('Out of stock.');
                } elseif ($item->quantity > $available) {
                    $issues[] = __('Only :count left.', ['count' => $available]);
                }
            }

            if ($unit) {
                $lineTotal = $unit->multiply($item->quantity);
                $subtotal = $subtotal->add($lineTotal);
            }

            $lines[] = new CartLine($item, $variant, $unit, $lineTotal, $available, $issues);
        }

        $ready = $lines !== [] && collect($lines)->every(fn (CartLine $line) => $line->ok());

        return new CartQuote($currency, $preferred, $lines, $subtotal, $ready);
    }
}
