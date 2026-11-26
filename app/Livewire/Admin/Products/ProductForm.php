<?php

namespace App\Livewire\Admin\Products;

use App\Domain\Catalog\Actions\SaveProduct;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Enums\PurchaseMode;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductTranslation;
use App\Support\Money;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
class ProductForm extends Component
{
    use WithFileUploads;

    public ?Product $product = null;

    // Numeric inputs are strings in the component and cast in payload(): empty inputs arrive as ''.
    public string $sku = '';
    public string $brand = '';
    public string $category_id = '';
    public string $status = 'draft';
    public string $purchase_mode = 'enquiry_only';
    public string $net_weight_grams = '';
    public string $packaging_type = '';
    public string $shelf_life_days = '';
    public string $country_of_origin = 'CN';

    /** @var array<string, array<string, string>> locale => field => value */
    public array $tr = [];

    /** @var array<int, array<string, mixed>> */
    public array $variants = [];

    public array $uploads = [];

    public function mount(?Product $product = null): void
    {
        Gate::authorize('products.manage');

        $this->tr = $this->blankTranslations();

        if (! $product?->exists) {
            $this->variants = [$this->blankVariant()];

            return;
        }

        $this->product = $product;
        $this->sku = $product->sku;
        $this->brand = (string) $product->brand;
        $this->category_id = (string) $product->category_id;
        $this->status = $product->status->value;
        $this->purchase_mode = $product->purchase_mode->value;
        $this->net_weight_grams = (string) $product->net_weight_grams;
        $this->packaging_type = (string) $product->packaging_type;
        $this->shelf_life_days = (string) $product->shelf_life_days;
        $this->country_of_origin = (string) $product->country_of_origin;

        foreach ($product->translations as $t) {
            foreach (['name', 'slug', 'description', 'ingredients', 'storage_conditions'] as $field) {
                $this->tr[$t->locale][$field] = (string) $t->{$field};
            }
        }

        $this->variants = $product->variants()->with('prices')->orderBy('id')->get()->map(function ($variant) {
            $prices = $this->blankPrices();

            foreach ($variant->prices as $price) {
                $prices[$price->currency . '_' . $price->price_type->value] =
                    Money::of($price->amount_minor, $price->currency)->toDecimalString();
            }

            return [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'packaging_size' => $variant->packaging_size,
                'unit' => $variant->unit,
                'moq' => (string) $variant->moq,
                'units_per_case' => (string) $variant->units_per_case,
                'is_active' => $variant->is_active,
                'prices' => $prices,
            ];
        })->all();
    }

    public function addVariant(): void
    {
        $this->variants[] = $this->blankVariant();
    }

    public function removeVariant(int $index): void
    {
        if (count($this->variants) > 1) {
            unset($this->variants[$index]);
            $this->variants = array_values($this->variants);
        }
    }

    public function save(SaveProduct $action)
    {
        Gate::authorize('products.manage');

        $this->validate();
        $this->assertSlugsFree();

        // A ValidationException thrown by the action is shown on the form by Livewire.
        $product = $action->handle($this->payload(), $this->product);

        $this->storeUploads($product);

        session()->flash('status', 'Product saved.');

        return $this->redirectRoute('admin.products.edit', ['product' => $product]);
    }

    public function removeImage(int $imageId): void
    {
        Gate::authorize('products.manage');
        abort_if(! $this->product, 404);

        $image = $this->product->images()->findOrFail($imageId);
        Storage::disk(config('commerce.media_disk'))->delete($image->path);
        $image->delete();
    }

    public function makePrimary(int $imageId): void
    {
        Gate::authorize('products.manage');
        abort_if(! $this->product, 404);

        $this->product->images()->increment('sort_order');
        $this->product->images()->whereKey($imageId)->update(['sort_order' => 0]);
    }

    public function render()
    {
        return view('livewire.admin.products.product-form', [
            'categories' => Category::with('translations')->orderBy('sort_order')->get(),
            'images' => $this->product?->images()->get() ?? collect(),
            'statuses' => ProductStatus::cases(),
            'modes' => PurchaseMode::cases(),
        ]);
    }

    protected function rules(): array
    {
        $productId = $this->product?->id;

        $rules = [
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($productId)],
            'brand' => ['nullable', 'string', 'max:40'],
            'category_id' => ['required', 'exists:categories,id'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'purchase_mode' => ['required', Rule::enum(PurchaseMode::class)],
            'net_weight_grams' => ['nullable', 'integer', 'min:0'],
            'packaging_type' => ['nullable', 'string', 'max:64'],
            'shelf_life_days' => ['nullable', 'integer', 'min:0'],
            'country_of_origin' => ['required', 'alpha', 'size:2'],

            'tr.en.name' => ['required', 'string', 'max:255'],
            'tr.*.name' => ['nullable', 'string', 'max:255'],
            'tr.*.slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'tr.*.description' => ['nullable', 'string', 'max:5000'],
            'tr.*.ingredients' => ['nullable', 'string', 'max:5000'],
            'tr.*.storage_conditions' => ['nullable', 'string', 'max:2000'],

            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.sku' => ['required', 'string', 'max:64', 'distinct'],
            'variants.*.packaging_size' => ['required', 'string', 'max:64'],
            'variants.*.unit' => ['required', 'string', 'max:20'],
            'variants.*.moq' => ['required', 'integer', 'min:1'],
            'variants.*.units_per_case' => ['nullable', 'integer', 'min:1'],
            'variants.*.is_active' => ['boolean'],
            'variants.*.prices.*' => ['nullable', 'regex:/^\d+(\.\d+)?$/'],

            'uploads.*' => ['image', 'max:5120'],
        ];

        foreach ($this->variants as $i => $variant) {
            $rules["variants.$i.sku"][] = Rule::unique('product_variants', 'sku')->ignore($variant['id'] ?? null);
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'variants.*.prices.*.regex' => 'Use digits and a "." decimal point, for example 5.99.',
        ];
    }

    private function assertSlugsFree(): void
    {
        foreach (config('commerce.locales') as $locale) {
            $slug = $this->tr[$locale]['slug'] ?? '';

            if ($slug === '') {
                continue;
            }

            $taken = ProductTranslation::where('locale', $locale)
                ->where('slug', $slug)
                ->when($this->product, fn ($q) => $q->where('product_id', '!=', $this->product->id))
                ->exists();

            if ($taken) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "tr.$locale.slug" => 'This slug is already used by another product.',
                ]);
            }
        }
    }

    private function payload(): array
    {
        $nullableInt = fn (string $v) => $v === '' ? null : (int) $v;

        return [
            'sku' => trim($this->sku),
            'brand' => $this->brand !== '' ? $this->brand : null,
            'category_id' => (int) $this->category_id,
            'status' => $this->status,
            'purchase_mode' => $this->purchase_mode,
            'net_weight_grams' => $nullableInt($this->net_weight_grams),
            'packaging_type' => $this->packaging_type !== '' ? $this->packaging_type : null,
            'shelf_life_days' => $nullableInt($this->shelf_life_days),
            'country_of_origin' => strtoupper($this->country_of_origin),
            'translations' => $this->tr,
            'variants' => collect($this->variants)->map(fn ($v) => [
                'id' => $v['id'] ?? null,
                'sku' => trim($v['sku']),
                'packaging_size' => trim($v['packaging_size']),
                'unit' => trim($v['unit']),
                'moq' => (int) $v['moq'],
                'units_per_case' => $nullableInt((string) ($v['units_per_case'] ?? '')),
                'is_active' => (bool) ($v['is_active'] ?? true),
                'prices' => $v['prices'] ?? [],
            ])->all(),
        ];
    }

    private function storeUploads(Product $product): void
    {
        if ($this->uploads === []) {
            return;
        }

        $disk = config('commerce.media_disk');
        $product->load('translations');
        $order = (int) $product->images()->max('sort_order');

        foreach ($this->uploads as $file) {
            $path = $file->store("products/{$product->public_id}", ['disk' => $disk]);

            $product->images()->create([
                'path' => $path,
                'alt_text' => $product->trans('name'),
                'sort_order' => ++$order,
            ]);
        }

        $this->uploads = [];
    }

    private function blankTranslations(): array
    {
        $blank = ['name' => '', 'slug' => '', 'description' => '', 'ingredients' => '', 'storage_conditions' => ''];

        return collect(config('commerce.locales'))->mapWithKeys(fn ($l) => [$l => $blank])->all();
    }

    private function blankPrices(): array
    {
        $prices = [];

        foreach (array_keys(config('commerce.currencies')) as $currency) {
            foreach (config('commerce.price_types') as $type) {
                $prices["{$currency}_{$type}"] = '';
            }
        }

        return $prices;
    }

    private function blankVariant(): array
    {
        return [
            'id' => null, 'sku' => '', 'packaging_size' => '', 'unit' => 'ml', 'moq' => '1',
            'units_per_case' => '', 'is_active' => true, 'prices' => $this->blankPrices(),
        ];
    }
}
