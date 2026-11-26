<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\PriceType;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Enums\PurchaseMode;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Inventory\Models\Warehouse;
use Illuminate\Database\Seeder;

/** PLACEHOLDER data for development only. Real copy and prices come from the client. */
class SampleCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $warehouse = Warehouse::where('is_default', true)->firstOrFail();

        $category = Category::create(['slug' => 'sauces', 'status' => ProductStatus::Active, 'sort_order' => 1]);
        $category->translations()->createMany([
            ['locale' => 'en', 'name' => 'Sauces & Condiments'],
            ['locale' => 'zh_CN', 'name' => '酱料与调味品'],
        ]);

        $product = Product::create([
            'sku' => 'YJ-SOY-001',
            'category_id' => $category->id,
            'status' => ProductStatus::Active,
            'purchase_mode' => PurchaseMode::Both,
            'net_weight_grams' => 500,
            'packaging_type' => 'glass bottle',
            'shelf_life_days' => 730,
            'country_of_origin' => 'CN',
        ]);

        $product->translations()->createMany([
            ['locale' => 'en', 'name' => 'Light Soy Sauce', 'slug' => 'light-soy-sauce', 'description' => 'Naturally brewed light soy sauce.', 'ingredients' => 'Water, soybeans, wheat, salt'],
            ['locale' => 'zh_CN', 'name' => '生抽', 'slug' => 'sheng-chou', 'description' => '天然酿造生抽。', 'ingredients' => '水、大豆、小麦、食盐'],
        ]);

        $bottle = $product->variants()->create([
            'sku' => 'YJ-SOY-001-500ML', 'packaging_size' => '500', 'unit' => 'ml', 'moq' => 1,
        ]);
        $case = $product->variants()->create([
            'sku' => 'YJ-SOY-001-CASE12', 'packaging_size' => '12 x 500', 'unit' => 'ml', 'moq' => 10, 'units_per_case' => 12,
        ]);

        $bottle->prices()->createMany([
            ['currency' => 'USD', 'price_type' => PriceType::Retail, 'amount_minor' => 599],
            ['currency' => 'CNY', 'price_type' => PriceType::Retail, 'amount_minor' => 3900],
        ]);
        $case->prices()->create(['currency' => 'USD', 'price_type' => PriceType::Wholesale, 'amount_minor' => 4800]);

        foreach ([[$bottle, 500], [$case, 200]] as [$variant, $qty]) {
            Inventory::create([
                'variant_id' => $variant->id, 'warehouse_id' => $warehouse->id,
                'quantity_on_hand' => $qty, 'low_stock_threshold' => 20,
            ]);
            InventoryMovement::create([
                'variant_id' => $variant->id, 'warehouse_id' => $warehouse->id,
                'movement_type' => MovementType::Receipt, 'quantity' => $qty, 'note' => 'Opening stock (seed)',
            ]);
        }
    }
}
