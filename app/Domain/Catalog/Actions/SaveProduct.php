<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Enums\PurchaseMode;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductTranslation;
use App\Support\MoneyParser;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class SaveProduct
{
    private const PRODUCT_FIELDS = [
        'sku', 'brand', 'category_id', 'status', 'purchase_mode',
        'net_weight_grams', 'packaging_type', 'shelf_life_days', 'country_of_origin',
    ];

    private const TRANSLATION_FIELDS = ['name', 'slug', 'description', 'ingredients', 'storage_conditions'];

    private const VARIANT_FIELDS = ['sku', 'packaging_size', 'unit', 'moq', 'units_per_case', 'is_active'];

    /**
     * @param array $data {
     *   sku, brand, category_id, status, purchase_mode, net_weight_grams, packaging_type,
     *   shelf_life_days, country_of_origin,
     *   translations: [locale => [name, slug, description, ingredients, storage_conditions]],
     *   variants: [[id, sku, packaging_size, unit, moq, units_per_case, is_active, prices: ["USD_retail" => "5.99"]]]
     * }
     */
    public function handle(array $data, ?Product $product = null): Product
    {
        $this->assertRules($data);

        return DB::transaction(function () use ($data, $product) {
            $attributes = Arr::only($data, self::PRODUCT_FIELDS);

            if ($product) {
                $product->update($attributes);
            } else {
                $product = Product::create($attributes);
            }

            $this->syncTranslations($product, $data['translations']);
            $this->syncVariants($product, $data['variants'] ?? []);

            return $product->refresh();
        });
    }

    private function assertRules(array $data): void
    {
        if (blank($data['translations']['en']['name'] ?? null)) {
            throw ValidationException::withMessages(['tr.en.name' => 'An English product name is required.']);
        }

        if (ProductStatus::from($data['status']) !== ProductStatus::Active) {
            return;
        }

        $active = collect($data['variants'] ?? [])->filter(fn ($v) => $v['is_active'] ?? true);

        if ($active->isEmpty()) {
            throw ValidationException::withMessages([
                'variants' => 'An active product needs at least one active variant.',
            ]);
        }

        if (! PurchaseMode::from($data['purchase_mode'])->allowsRetail()) {
            return;
        }

        foreach ($active as $i => $variant) {
            $hasRetail = collect($variant['prices'] ?? [])
                ->contains(fn ($raw, $key) => str_ends_with((string) $key, '_retail') && filled($raw));

            if (! $hasRetail) {
                throw ValidationException::withMessages([
                    "variants.$i.prices" => 'Retail-enabled products need a retail price on every active variant.',
                ]);
            }
        }
    }

    private function syncTranslations(Product $product, array $translations): void
    {
        foreach (config('commerce.locales') as $locale) {
            $t = $translations[$locale] ?? [];

            if (blank($t['name'] ?? null)) {
                $product->translations()->where('locale', $locale)->delete();
                continue;
            }

            $attributes = Arr::only($t, self::TRANSLATION_FIELDS);

            foreach (['description', 'ingredients', 'storage_conditions'] as $field) {
                $attributes[$field] = filled($attributes[$field] ?? null) ? $attributes[$field] : null;
            }

            $attributes['slug'] = filled($attributes['slug'] ?? null)
                ? $attributes['slug']
                : $this->uniqueSlug($locale, $translations, $product);

            $product->translations()->updateOrCreate(['locale' => $locale], $attributes);
        }
    }

    /** Chinese names do not slugify, so non-English slugs derive from the English name plus a locale suffix. */
    private function uniqueSlug(string $locale, array $translations, Product $product): string
    {
        $base = Str::slug($translations['en']['name'] ?? '') ?: Str::slug($product->sku);
        $candidate = $locale === 'en' ? $base : $base . '-' . Str::slug($locale);

        $slug = $candidate;
        $n = 2;

        while (ProductTranslation::where('locale', $locale)
            ->where('slug', $slug)
            ->where('product_id', '!=', $product->id)
            ->exists()) {
            $slug = $candidate . '-' . $n++;
        }

        return $slug;
    }

    private function syncVariants(Product $product, array $variants): void
    {
        $keep = [];

        foreach ($variants as $row) {
            $variant = ($row['id'] ?? null)
                ? $product->variants()->findOrFail($row['id'])
                : $product->variants()->make();

            $attributes = Arr::only($row, self::VARIANT_FIELDS);
            $attributes['is_active'] = $attributes['is_active'] ?? true;
            $variant->fill($attributes)->save();

            $keep[] = $variant->id;

            foreach ($row['prices'] ?? [] as $key => $raw) {
                [$currency, $type] = array_pad(explode('_', (string) $key, 2), 2, null);

                if (! array_key_exists($currency, config('commerce.currencies'))
                    || ! in_array($type, config('commerce.price_types'), true)) {
                    throw new InvalidArgumentException("Unknown price key [$key].");
                }

                if (blank($raw)) {
                    $variant->prices()->where('currency', $currency)->where('price_type', $type)->delete();
                    continue;
                }

                $variant->prices()->updateOrCreate(
                    ['currency' => $currency, 'price_type' => $type],
                    ['amount_minor' => MoneyParser::toMinor((string) $raw, $currency)],
                );
            }
        }

        // Variants dropped from the payload are soft-deleted, never hard-deleted.
        $product->variants()->whereNotIn('id', $keep)->get()->each->delete();
    }
}
