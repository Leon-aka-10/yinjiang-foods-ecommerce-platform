<?php

use App\Domain\Catalog\Actions\SaveProduct;
use App\Domain\Catalog\Enums\PriceType;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Livewire\Admin\Products\ProductForm;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([CurrencySeeder::class, RoleSeeder::class]);
    $this->category = Category::create(['slug' => 'soy-sauce', 'status' => ProductStatus::Active]);
});

function catalogPayload(Category $category, array $override = []): array
{
    return array_replace([
        'sku' => 'T-001', 'brand' => 'Yinjiang', 'category_id' => $category->id,
        'status' => 'active', 'purchase_mode' => 'both',
        'net_weight_grams' => 500, 'packaging_type' => 'bottle', 'shelf_life_days' => 730, 'country_of_origin' => 'CN',
        'translations' => [
            'en' => ['name' => 'Test Soy', 'slug' => '', 'description' => 'Desc', 'ingredients' => '', 'storage_conditions' => ''],
            'zh_CN' => ['name' => '测试酱油', 'slug' => '', 'description' => '', 'ingredients' => '', 'storage_conditions' => ''],
        ],
        'variants' => [[
            'id' => null, 'sku' => 'T-001-500', 'packaging_size' => '500', 'unit' => 'ml', 'moq' => 1,
            'units_per_case' => null, 'is_active' => true,
            'prices' => ['USD_retail' => '5.99', 'USD_wholesale' => '48.00', 'CNY_retail' => '39.00'],
        ]],
    ], $override);
}

it('creates a product with translations, variants and prices in minor units', function () {
    $product = app(SaveProduct::class)->handle(catalogPayload($this->category));

    $variant = $product->variants->first();

    expect($product->translations)->toHaveCount(2)
        ->and($product->translations->firstWhere('locale', 'en')->slug)->toBe('test-soy')
        ->and($product->translations->firstWhere('locale', 'zh_CN')->slug)->toBe('test-soy-zh-cn')
        ->and($variant->priceFor('USD', PriceType::Retail)->amountMinor)->toBe(599)
        ->and($variant->priceFor('CNY', PriceType::Retail)->amountMinor)->toBe(3900)
        ->and($variant->priceFor('USD', PriceType::Wholesale)->amountMinor)->toBe(4800);
});

it('rejects an active retail product that has no retail price', function () {
    $payload = catalogPayload($this->category);
    $payload['variants'][0]['prices'] = ['USD_wholesale' => '48.00'];

    app(SaveProduct::class)->handle($payload);
})->throws(ValidationException::class);

it('requires an english name', function () {
    $payload = catalogPayload($this->category);
    $payload['translations']['en']['name'] = '';

    app(SaveProduct::class)->handle($payload);
})->throws(ValidationException::class);

it('soft-deletes variants that are dropped on update', function () {
    $payload = catalogPayload($this->category);
    $payload['variants'][] = [
        'id' => null, 'sku' => 'T-001-CASE', 'packaging_size' => '12 x 500', 'unit' => 'ml', 'moq' => 10,
        'units_per_case' => 12, 'is_active' => true, 'prices' => ['USD_retail' => '60.00'],
    ];

    $product = app(SaveProduct::class)->handle($payload);
    expect($product->variants)->toHaveCount(2);

    $keepId = $product->variants->firstWhere('sku', 'T-001-500')->id;
    $update = catalogPayload($this->category);
    $update['variants'][0]['id'] = $keepId;

    app(SaveProduct::class)->handle($update, $product);

    expect(ProductVariant::where('product_id', $product->id)->count())->toBe(1)
        ->and(ProductVariant::withTrashed()->where('product_id', $product->id)->count())->toBe(2);
});

it('lists only active products on the storefront', function () {
    app(SaveProduct::class)->handle(catalogPayload($this->category));

    $draft = catalogPayload($this->category, ['sku' => 'T-002', 'status' => 'draft']);
    $draft['translations']['en']['name'] = 'Hidden Draft';
    $draft['variants'][0]['sku'] = 'T-002-500';
    app(SaveProduct::class)->handle($draft);

    $this->get('/products')->assertOk()->assertSee('Test Soy')->assertDontSee('Hidden Draft');
});

it('hides wholesale prices from guests and shows them to approved wholesale accounts', function () {
    app(SaveProduct::class)->handle(catalogPayload($this->category));

    $this->get('/products/test-soy')->assertOk()->assertSee('$5.99')->assertDontSee('$48.00');

    // 'status' is set explicitly: a freshly created model does not hold DB column defaults.
    $wholesale = User::factory()->create([
        'account_type' => 'wholesale',
        'status' => 'active',
        'wholesale_approved_at' => now(),
    ]);

    $this->actingAs($wholesale)->get('/products/test-soy')->assertOk()->assertSee('$48.00');
});

it('shows the default currency price, labelled, when the chosen currency has none', function () {
    $payload = catalogPayload($this->category);
    $payload['variants'][0]['prices'] = ['USD_retail' => '5.99'];
    app(SaveProduct::class)->handle($payload);

    $this->withSession(['currency' => 'GBP'])->get('/products/test-soy')
        ->assertOk()->assertSee('$5.99')->assertSee('(USD)');
});

it('blocks non-catalogue staff from the admin product screens', function () {
    $retail = User::factory()->create();
    $retail->assignRole('retail_customer');

    $sales = User::factory()->create();
    $sales->assignRole('sales_manager'); // has products.view, not products.manage

    $inventory = User::factory()->create();
    $inventory->assignRole('inventory_manager');

    $this->actingAs($retail)->get('/admin/products')->assertForbidden();
    $this->actingAs($sales)->get('/admin/products')->assertForbidden();
    $this->actingAs($inventory)->get('/admin/products')->assertOk();
});

it('lets an inventory manager create a product with an image through the admin form', function () {
    Storage::fake(config('commerce.media_disk'));

    $user = User::factory()->create();
    $user->assignRole('inventory_manager');

    Livewire::actingAs($user)->test(ProductForm::class)
        ->set('sku', 'LW-001')
        ->set('category_id', (string) $this->category->id)
        ->set('status', 'draft')
        ->set('purchase_mode', 'both')
        ->set('tr.en.name', 'Livewire Soy')
        ->set('variants.0.sku', 'LW-001-500')
        ->set('variants.0.packaging_size', '500')
        ->set('variants.0.unit', 'ml')
        ->set('variants.0.moq', '1')
        ->set('variants.0.prices.USD_retail', '5.99')
        ->set('uploads', [UploadedFile::fake()->image('front.jpg')])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $product = Product::where('sku', 'LW-001')->firstOrFail();
    $image = $product->images->first();

    expect($product->images)->toHaveCount(1);
    Storage::disk(config('commerce.media_disk'))->assertExists($image->path);
});

it('refuses the admin form to users without catalogue permission', function () {
    $retail = User::factory()->create();
    $retail->assignRole('retail_customer');

    Livewire::actingAs($retail)->test(ProductForm::class)->assertForbidden();
});
