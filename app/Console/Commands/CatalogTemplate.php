<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CatalogTemplate extends Command
{
    protected $signature = 'catalog:template {path=storage/app/catalog/products.template.csv}';

    protected $description = 'Write an example CSV for catalog:import (header plus two EXAMPLE rows)';

    public function handle(): int
    {
        $path = base_path($this->argument('path'));
        @mkdir(dirname($path), 0775, true);

        $columns = ImportCatalog::columns();

        $rows = [
            [
                'sku' => 'EXAMPLE-001', 'brand' => 'Yinjiang', 'category_slug' => 'soy-sauce',
                'status' => 'draft', 'purchase_mode' => 'both', 'net_weight_grams' => '500',
                'packaging_type' => 'glass bottle', 'shelf_life_days' => '730', 'country_of_origin' => 'CN',
                'name_en' => 'EXAMPLE Light Soy Sauce', 'name_zh_CN' => '示例 生抽',
                'variant_sku' => 'EXAMPLE-001-500ML', 'packaging_size' => '500', 'unit' => 'ml', 'moq' => '1',
                'variant_active' => 'true', 'price_USD_retail' => '5.99', 'price_CNY_retail' => '39.00',
                'image_files' => 'example-front.jpg|example-side.jpg',
            ],
            [
                'sku' => 'EXAMPLE-001',
                'variant_sku' => 'EXAMPLE-001-CASE12', 'packaging_size' => '12 x 500', 'unit' => 'ml', 'moq' => '10',
                'units_per_case' => '12', 'variant_active' => 'true', 'price_USD_wholesale' => '48.00',
            ],
        ];

        $handle = fopen($path, 'w');
        fputcsv($handle, $columns, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($c) => $row[$c] ?? '', $columns), ',', '"', '');
        }

        fclose($handle);

        $this->info("Template written to $path");

        return self::SUCCESS;
    }
}
