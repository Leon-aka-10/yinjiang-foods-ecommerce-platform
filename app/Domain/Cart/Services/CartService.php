<?php

namespace App\Domain\Cart\Services;

use App\Domain\Cart\Exceptions\CartException;
use App\Domain\Cart\Models\Cart;
use App\Domain\Cart\Models\CartItem;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartService
{
    public const TOKEN_KEY = 'cart_token';

    /** The active cart of the logged-in user, or of the guest session. */
    public function current(bool $create = false): ?Cart
    {
        if ($user = auth()->user()) {
            $cart = Cart::where('user_id', $user->id)->where('status', 'active')->orderBy('id')->first();

            if ($cart || ! $create) {
                return $cart;
            }

            return Cart::create(['user_id' => $user->id, 'status' => 'active']);
        }

        $token = session(self::TOKEN_KEY);

        if ($token) {
            $cart = Cart::where('token', $token)->where('status', 'active')->first();

            if ($cart) {
                return $cart;
            }
        }

        if (! $create) {
            return null;
        }

        $token = (string) Str::ulid();
        session([self::TOKEN_KEY => $token]);

        return Cart::create(['token' => $token, 'status' => 'active']);
    }

    public function count(): int
    {
        $cart = $this->current();

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    public function add(int $variantId, int $quantity): CartItem
    {
        $variant = ProductVariant::with('product')->findOrFail($variantId);
        $this->assertPurchasable($variant);

        if ($quantity < max(1, $variant->moq)) {
            throw new CartException(__('Minimum order quantity is :count.', ['count' => max(1, $variant->moq)]));
        }

        $cart = $this->current(create: true);
        $max = config('commerce.cart.max_line_quantity');

        return DB::transaction(function () use ($cart, $variant, $quantity, $max) {
            $item = CartItem::where('cart_id', $cart->id)->where('variant_id', $variant->id)->lockForUpdate()->first();
            $total = min($max, ($item?->quantity ?? 0) + $quantity);

            if ($item) {
                $item->update(['quantity' => $total]);

                return $item;
            }

            return $cart->items()->create(['variant_id' => $variant->id, 'quantity' => $total]);
        });
    }

    /** Sets a line quantity; zero or less removes the line. */
    public function setQuantity(int $itemId, int $quantity): void
    {
        $cart = $this->current();
        abort_if(! $cart, 404);

        $item = $cart->items()->with('variant')->findOrFail($itemId); // scoped to the caller's own cart

        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        $min = max(1, (int) $item->variant?->moq);

        if ($quantity < $min) {
            throw new CartException(__('Minimum order quantity is :count.', ['count' => $min]));
        }

        $item->update(['quantity' => min($quantity, config('commerce.cart.max_line_quantity'))]);
    }

    public function remove(int $itemId): void
    {
        $this->setQuantity($itemId, 0);
    }

    /** Called at login: fold the guest cart into the user's cart. */
    public function mergeGuestInto(User $user, string $token): void
    {
        $guest = Cart::where('token', $token)->where('status', 'active')->first();

        if (! $guest) {
            return;
        }

        DB::transaction(function () use ($user, $guest) {
            $target = Cart::firstOrCreate(['user_id' => $user->id, 'status' => 'active']);
            $max = config('commerce.cart.max_line_quantity');

            foreach ($guest->items as $item) {
                $existing = $target->items()->where('variant_id', $item->variant_id)->first();

                if ($existing) {
                    $existing->update(['quantity' => min($max, $existing->quantity + $item->quantity)]);
                } else {
                    $item->update(['cart_id' => $target->id]);
                }
            }

            $guest->delete();
        });

        session()->forget(self::TOKEN_KEY);
    }

    private function assertPurchasable(ProductVariant $variant): void
    {
        $product = $variant->product;

        $ok = $variant->is_active
            && $product
            && $product->status === ProductStatus::Active
            && $product->purchase_mode->allowsRetail()
            && $variant->prices()->where('price_type', 'retail')->exists();

        if (! $ok) {
            throw new CartException(__('This item is not available for online purchase.'));
        }
    }
}
