<?php

namespace App\Domain\Orders\Actions;

use App\Domain\Cart\Models\Cart;
use App\Domain\Cart\Services\CartPricer;
use App\Domain\Identity\Models\Address;
use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\OrderType;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Orders\Events\OrderPlaced;
use App\Domain\Orders\Exceptions\CheckoutException;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Services\OrderReference;
use App\Domain\Shipping\Services\ShippingCalculator;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PlaceRetailOrder
{
    public function __construct(
        private CartPricer $pricer,
        private ShippingCalculator $shipping,
        private InventoryService $inventory,
    ) {}

    /**
     * @throws CheckoutException        cart/address/shipping problems
     * @throws \App\Domain\Inventory\Exceptions\InsufficientStockException  lost the race for the last units
     */
    public function handle(
        User $user,
        Cart $cart,
        Address $shippingAddress,
        Address $billingAddress,
        string $idempotencyKey,
        ?string $notes = null,
    ): Order {
        if ($shippingAddress->user_id !== $user->id || $billingAddress->user_id !== $user->id) {
            throw new CheckoutException(__('Invalid address.'));
        }

        // A retry or double click with the same key returns the order that already exists.
        if ($existing = $this->existing($user, $idempotencyKey)) {
            return $existing;
        }

        try {
            // Retry the whole transaction if MySQL picks it as a deadlock victim.
            return DB::transaction(
                fn () => $this->place($user, $cart, $shippingAddress, $billingAddress, $idempotencyKey, $notes),
                attempts: 3,
            );
        } catch (UniqueConstraintViolationException $e) {
            // Two identical submissions raced; the loser fails at the unique key and rolled back.
            return $this->existing($user, $idempotencyKey) ?? throw $e;
        }
    }

    private function existing(User $user, string $key): ?Order
    {
        return Order::where('idempotency_key', $key)->where('user_id', $user->id)->first();
    }

    private function place(
        User $user,
        Cart $cart,
        Address $shippingAddress,
        Address $billingAddress,
        string $key,
        ?string $notes,
    ): Order {
        // Lock the cart so two submissions cannot both consume it.
        $cart = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();

        if ($cart->status !== 'active' || $cart->user_id !== $user->id) {
            throw new CheckoutException(__('Your cart is no longer available.'));
        }

        // Re-price from the database. Nothing from the browser is trusted.
        $quote = $this->pricer->quote($cart);

        if (! $quote->checkoutReady) {
            throw new CheckoutException(__('Some items in your cart need attention.'));
        }

        $shipping = $this->shipping->quote($shippingAddress->country_code, $quote->currency);

        if (! $shipping) {
            throw new CheckoutException(__('We cannot ship to this address in :currency.', ['currency' => $quote->currency]));
        }

        $total = $quote->subtotal->add($shipping->amount);

        $order = Order::create([
            'reference' => OrderReference::generate(),
            'idempotency_key' => $key,
            'user_id' => $user->id,
            'order_type' => OrderType::Retail,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'currency' => $quote->currency,
            'currency_precision' => $quote->subtotal->precision,
            'subtotal_minor' => $quote->subtotal->amountMinor,
            'shipping_minor' => $shipping->amount->amountMinor,
            'tax_minor' => 0,
            'total_minor' => $total->amountMinor,
            'customer_email' => $user->email,
            'customer_phone' => $shippingAddress->phone ?: $user->phone,
            'shipping_address' => $this->snapshot($shippingAddress),
            'billing_address' => $this->snapshot($billingAddress),
            'shipping_zone_name' => $shipping->zone->name,
            'notes' => $notes,
            'placed_at' => now(),
            'reservation_expires_at' => now()->addMinutes(config('commerce.checkout.reservation_minutes')),
        ]);

        $quantities = [];

        foreach ($quote->lines as $line) {
            $quantities[$line->variant->id] = ($quantities[$line->variant->id] ?? 0) + $line->item->quantity;
        }

        // The authoritative stock check: row locks, held until this transaction commits.
        $warehouses = $this->inventory->reserve($order, $quantities);

        foreach ($quote->lines as $line) {
            $variant = $line->variant;
            $product = $variant->product;

            $order->items()->create([
                'variant_id' => $variant->id,
                'warehouse_id' => $warehouses[$variant->id],
                'sku_snapshot' => $variant->sku,
                'name_snapshot' => $product->translations->firstWhere('locale', 'en')?->name ?? $product->sku,
                'name_snapshot_zh' => $product->translations->firstWhere('locale', 'zh_CN')?->name,
                'packaging_snapshot' => trim($variant->packaging_size . ' ' . $variant->unit),
                'quantity' => $line->item->quantity,
                'unit_price_minor' => $line->unitPrice->amountMinor,
                'line_total_minor' => $line->lineTotal->amountMinor,
            ]);
        }

        $order->history()->create(['from_status' => null, 'to_status' => OrderStatus::PendingPayment->value, 'note' => 'Order placed', 'user_id' => $user->id]);

        $cart->update(['status' => 'converted']);

        OrderPlaced::dispatch($order);

        return $order;
    }

    private function snapshot(Address $address): array
    {
        return Arr::only($address->toArray(), [
            'recipient_name', 'company', 'phone', 'country_code', 'state', 'city',
            'postal_code', 'address_line1', 'address_line2',
        ]);
    }
}
