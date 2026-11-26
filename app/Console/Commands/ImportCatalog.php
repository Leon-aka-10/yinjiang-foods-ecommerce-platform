<?php

namespace App\Console\Commands;

use App\Domain\Catalog\Actions\SaveProduct;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ImportCatalog extends Command
{
    protected $signature = 'catalog:import
        {file : Path to the CSV file}
        {--images= : Directory containing the image files named in image_files}
        {--dry-run : Validate everything, then roll back}';

    protected $description = 'Import products, variants and prices from a CSV (one row per variant)';

    private const TEXT_FIELDS = ['name', 'description', 'ingredients', 'storage_conditions'];

    public static function columns(): array
    {
        $columns = ['sku', 'brand', 'category_slug', 'status', 'purchase_mode', 'net_weight_grams',
            'packaging_type', 'shelf_life_days', 'country_of_origin'];

        foreach (self::TEXT_FIELDS as $field) {
            foreach (config('commerce.locales') as $locale) {
                $columns[] = "{$field}_{$locale}";
            }
        }

        array_push($columns, 'variant_sku', 'packaging_size', 'unit', 'moq', 'units_per_case', 'variant_active');

        foreach (array_keys(config('commerce.currencies')) as $currency) {
            foreach (config('commerce.price_types') as $type) {
                $columns[] = "price_{$currency}_{$type}";
            }
        }

        $columns[] = 'image_files';

        return $columns;
    }

    public function handle(SaveProduct $save): int
    {
        $file = $this->argument('file');

        if (! is_readable($file)) {
            $this->error("Cannot read [$file].");

            return self::FAILURE;
        }

        $handle = fopen($file, 'r');
        $header = fgetcsv($handle, null, ',', '"', '');
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]); // strip Excel BOM

        $missing = array_diff(['sku', 'category_slug', 'name_en', 'variant_sku', 'packaging_size', 'unit'], $header);

        if ($missing) {
            $this->error('Missing required columns: ' . implode(', ', $missing));

            return self::FAILURE;
        }

        $groups = [];
        $line = 1;

        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $line++;

            if ($row === [null]) {
                continue;
            }

            if (count($row) !== count($header)) {
                $this->error("Line $line has " . count($row) . ' columns, expected ' . count($header) . '.');

                return self::FAILURE;
            }

            $record = array_combine($header, $row);
            $groups[trim($record['sku'])][] = [$line, $record];
        }

        fclose($handle);

        $dry = (bool) $this->option('dry-run');
        $failures = 0;

        foreach ($groups as $sku => $rows) {
            if ($dry) {
                DB::beginTransaction();
            }

            try {
                $existing = Product::where('sku', $sku)->first();
                $product = $save->handle($this->payload($rows, $existing), $existing);
                $images = $this->resolveImages($rows[0][1]['image_files'] ?? '');

                if ($dry) {
                    $this->line("[dry-run] ok: $sku (" . count($rows) . ' variants, ' . count($images) . ' images)');
                } else {
                    $this->attachImages($product, $images);
                    $this->info("imported: $sku");
                }
            } catch (Throwable $e) {
                $failures++;
                $message = $e instanceof ValidationException
                    ? implode('; ', Arr::flatten($e->errors()))
                    : $e->getMessage();
                $this->error("$sku: $message");
            } finally {
                if ($dry) {
                    DB::rollBack();
                }
            }
        }

        $this->line(sprintf('%d product(s) processed, %d failed.', count($groups), $failures));

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function payload(array $rows, ?Product $existing): array
    {
        [$line, $first] = $rows[0];

        $category = Category::where('slug', trim($first['category_slug']))->first()
            ?? throw new RuntimeException("line $line: unknown category_slug [{$first['category_slug']}]");

        $translations = [];

        foreach (config('commerce.locales') as $locale) {
            foreach (self::TEXT_FIELDS as $field) {
                $translations[$locale][$field] = trim($first["{$field}_{$locale}"] ?? '');
            }
        }

        $variants = [];

        foreach ($rows as [$variantLine, $row]) {
            $variantSku = trim($row['variant_sku']);

            if ($variantSku === '') {
                throw new RuntimeException("line $variantLine: variant_sku is required");
            }

            $prices = [];

            foreach (array_keys(config('commerce.currencies')) as $currency) {
                foreach (config('commerce.price_types') as $type) {
                    $prices["{$currency}_{$type}"] = trim($row["price_{$currency}_{$type}"] ?? '');
                }
            }

            $unitsPerCase = trim($row['units_per_case'] ?? '');

            $variants[] = [
                'id' => $existing ? $this->variantId($existing, $variantSku) : null,
                'sku' => $variantSku,
                'packaging_size' => trim($row['packaging_size']),
                'unit' => trim($row['unit']),
                'moq' => (int) (trim($row['moq'] ?? '') ?: 1),
                'units_per_case' => $unitsPerCase !== '' ? (int) $unitsPerCase : null,
                'is_active' => ! in_array(strtolower(trim($row['variant_active'] ?? '')), ['0', 'false', 'no'], true),
                'prices' => $prices,
            ];
        }

        $nullable = fn (string $key) => ($v = trim($first[$key] ?? '')) !== '' ? $v : null;

        return [
            'sku' => trim($first['sku']),
            'brand' => $nullable('brand'),
            'category_id' => $category->id,
            'status' => trim($first['status'] ?? '') ?: 'draft',
            'purchase_mode' => trim($first['purchase_mode'] ?? '') ?: 'enquiry_only',
            'net_weight_grams' => $nullable('net_weight_grams') !== null ? (int) $first['net_weight_grams'] : null,
            'packaging_type' => $nullable('packaging_type'),
            'shelf_life_days' => $nullable('shelf_life_days') !== null ? (int) $first['shelf_life_days'] : null,
            'country_of_origin' => strtoupper(trim($first['country_of_origin'] ?? '') ?: 'CN'),
            'translations' => $translations,
            'variants' => $variants,
        ];
    }

    private function variantId(Product $product, string $sku): ?int
    {
        $variant = ProductVariant::withTrashed()
            ->where('product_id', $product->id)
            ->where('sku', $sku)
            ->first();

        if ($variant?->trashed()) {
            $variant->restore();
        }

        return $variant?->id;
    }

    /** @return string[] absolute file paths */
    private function resolveImages(string $names): array
    {
        $names = array_filter(array_map('trim', explode('|', $names)));

        if ($names === []) {
            return [];
        }

        $dir = $this->option('images');

        if (! $dir) {
            throw new RuntimeException('image_files is set but --images=<directory> was not given');
        }

        return array_map(function ($name) use ($dir) {
            $path = rtrim($dir, '/') . '/' . $name;

            if (! is_file($path)) {
                throw new RuntimeException("image not found: $path");
            }

            return $path;
        }, array_values($names));
    }

    private function attachImages(Product $product, array $paths): void
    {
        if ($paths === [] || $product->images()->exists()) {
            return;
        }

        $disk = Storage::disk(config('commerce.media_disk'));
        $product->load('translations');

        foreach ($paths as $i => $path) {
            $stored = $disk->putFileAs("products/{$product->public_id}", new File($path), basename($path));

            $product->images()->create([
                'path' => $stored,
                'alt_text' => $product->trans('name'),
                'sort_order' => $i,
            ]);
        }
    }
}
