<?php

use App\Domain\Cart\Models\Cart;
use App\Domain\Catalog\Actions\SaveProduct;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Identity\Models\Address;
use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\Warehouse;
use App\Domain\Orders\Actions\PlaceRetailOrder;
use App\Domain\Orders\Models\Order;
use App\Domain\Shipping\Models\ShippingZone;
use App\Domain\Shipping\Models\ShippingZoneCountry;
use App\Models\User;
use App\Support\MoneyParser;

/** A retail-purchasable variant with stock. Prices: USD retail plus any extras, e.g. ['CNY_retail' => '39.00']. */
function sellableVariant(int $stock = 10, string $usd = '5.99', array $extraPrices = [], int $moq = 1, string $mode = 'both'): ProductVariant
{
    static $n = 0;
    $n++;

    $category = Category::firstOrCreate(['slug' => 'test-cat'], ['status' => ProductStatus::Active]);

    $product = app(SaveProduct::class)->handle([
        'sku' => "H-$n", 'brand' => null, 'category_id' => $category->id, 'status' => 'active', 'purchase_mode' => $mode,
        'net_weight_grams' => null, 'packaging_type' => null, 'shelf_life_days' => null, 'country_of_origin' => 'CN',
        'translations' => [
            'en' => ['name' => "Helper Product $n", 'slug' => '', 'description' => '', 'ingredients' => '', 'storage_conditions' => ''],
            'zh_CN' => ['name' => '', 'slug' => '', 'description' => '', 'ingredients' => '', 'storage_conditions' => ''],
        ],
        'variants' => [[
            'id' => null, 'sku' => "H-$n-V", 'packaging_size' => '500', 'unit' => 'ml', 'moq' => $moq,
            'units_per_case' => null, 'is_active' => true,
            'prices' => ['USD_retail' => $usd] + $extraPrices,
        ]],
    ]);

    $variant = $product->variants->first();
    $warehouse = Warehouse::firstOrCreate(['code' => 'MAIN'], ['name' => 'Main', 'country_code' => 'CN', 'is_default' => true]);

    Inventory::create([
        'variant_id' => $variant->id, 'warehouse_id' => $warehouse->id,
        'quantity_on_hand' => $stock, 'low_stock_threshold' => 0,
    ]);

    return $variant;
}

/** An active shipping zone for one country with flat rates, e.g. ['USD' => '8.00']. */
function shippingZone(string $country = 'SG', array $rates = ['USD' => '8.00']): ShippingZone
{
    // A country can belong to only one zone, so reuse it if an earlier call in the test created it.
    if ($existing = ShippingZoneCountry::where('country_code', $country)->first()) {
        return $existing->zone;
    }

    $zone = ShippingZone::create(['name' => "Zone $country", 'delivery_days_min' => 5, 'delivery_days_max' => 10, 'is_active' => true]);
    $zone->countries()->create(['country_code' => $country]);

    foreach ($rates as $currency => $amount) {
        $zone->rates()->create(['currency' => $currency, 'amount_minor' => MoneyParser::toMinor($amount, $currency)]);
    }

    return $zone;
}

/** @return array{0: User, 1: Address} a verified customer with a shipping address */
function checkoutUser(string $country = 'SG'): array
{
    $user = User::factory()->create(['status' => 'active', 'account_type' => 'retail']);

    $address = $user->addresses()->create([
        'type' => 'shipping', 'recipient_name' => 'Test Buyer', 'country_code' => $country, 'city' => 'Singapore',
        'address_line1' => '1 Test Street', 'phone' => '+65 6123 4567', 'is_default' => true,
    ]);

    return [$user, $address];
}

function cartWith(User $user, ProductVariant $variant, int $quantity): Cart
{
    $cart = Cart::create(['user_id' => $user->id, 'status' => 'active']);
    $cart->items()->create(['variant_id' => $variant->id, 'quantity' => $quantity]);

    return $cart;
}

/** @return array{0: Order, 1: ProductVariant, 2: User} */
function placedOrder(int $quantity = 1, int $stock = 10): array
{
    $variant = sellableVariant(stock: $stock);
    shippingZone('SG', ['USD' => '8.00']);
    [$user, $address] = checkoutUser('SG');
    $cart = cartWith($user, $variant, $quantity);

    $order = app(PlaceRetailOrder::class)->handle($user, $cart, $address, $address, 'key-' . $user->id);

    return [$order, $variant, $user];
}

function wholesaleCustomer(): User
{
    $user = User::factory()->create([
        'account_type' => 'wholesale', 'status' => 'active',
        'wholesale_approved_at' => now(), 'company_name' => 'Acme Imports',
    ]);
    $user->assignRole('wholesale_customer');

    return $user;
}

function staffWithRole(string $role): User
{
    $user = User::factory()->create(['account_type' => 'staff', 'status' => 'active']);
    $user->assignRole($role);

    return $user;
}

/** Payload for SubmitRfq. $lines is [variant_id => quantity]. */
function rfqPayload(array $lines, array $override = []): array
{
    return array_replace([
        'company_name' => 'Acme Imports', 'contact_name' => 'Jo Buyer', 'contact_email' => 'jo@acme.test',
        'contact_phone' => '+65 6123 4567', 'destination_country' => 'SG', 'destination_port' => 'Singapore',
        'incoterm' => 'CIF', 'preferred_currency' => 'USD', 'requirements' => 'Halal documents please.',
        'ship_to' => [
            'recipient_name' => 'Acme Imports', 'company' => 'Acme Imports', 'phone' => '+65 6123 4567',
            'country_code' => 'SG', 'state' => '', 'city' => 'Singapore', 'postal_code' => '018956',
            'address_line1' => '1 Harbour Road', 'address_line2' => '',
        ],
        'lines' => collect($lines)->map(fn ($qty, $variantId) => [
            'variant_id' => $variantId, 'quantity' => $qty, 'requirements' => '',
        ])->values()->all(),
    ], $override);
}

/** An RFQ submitted by a wholesale customer for one variant. @return array{0: \App\Domain\RFQ\Models\Rfq, 1: User, 2: \App\Domain\Catalog\Models\ProductVariant} */
function submittedRfq(int $quantity = 10, string $wholesaleUsd = '4.80'): array
{
    $variant = sellableVariant(mode: 'both', extraPrices: ['USD_wholesale' => $wholesaleUsd]);
    $customer = wholesaleCustomer();
    $rfq = app(\App\Domain\RFQ\Actions\SubmitRfq::class)->handle($customer, rfqPayload([$variant->id => $quantity]), 'rfq-' . $customer->id);

    return [$rfq, $customer, $variant];
}

/** A draft v1 quotation for a fresh RFQ. @return array{0: \App\Domain\Quotations\Models\Quotation, 1: User, 2: User} quotation, customer, sales */
function draftQuotation(int $quantity = 10): array
{
    [$rfq, $customer] = submittedRfq($quantity);
    $sales = staffWithRole('sales_manager');
    $quotation = app(\App\Domain\Quotations\Actions\CreateQuotationFromRfq::class)->handle($rfq, $sales);

    return [$quotation, $customer, $sales];
}

/** A sent v1 quotation. @return array{0: \App\Domain\Quotations\Models\Quotation, 1: User, 2: User} */
function sentQuotation(int $quantity = 10): array
{
    [$quotation, $customer, $sales] = draftQuotation($quantity);
    $quotation = app(\App\Domain\Quotations\Actions\SendQuotation::class)->handle($quotation, $sales);

    return [$quotation, $customer, $sales];
}


/** A retail order that is fully paid and in processing. @return array{0: \App\Domain\Orders\Models\Order, 1: \App\Domain\Catalog\Models\ProductVariant, 2: User} */
function paidOrder(int $quantity = 1, int $stock = 10): array
{
    config(['payments.bank_transfer.accounts' => ['*' => ['account_name' => 'T', 'bank_name' => 'B', 'account_number' => '1', 'swift' => 'X']]]);

    [$order, $variant, $user] = placedOrder($quantity, $stock);

    $payment = app(\App\Domain\Payments\Actions\StartBankTransfer::class)->handle($order, $user);
    app(\App\Domain\Payments\Actions\ConfirmPayment::class)->handle($payment, $order->total_minor, 'TXN-' . $order->id, 'bank', staffWithRole('finance_manager'));

    return [$order->fresh(['items']), $variant, $user];
}
