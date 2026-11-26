<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['soy-sauce', 'Soy Sauce', '酱油'],
            ['oyster-sauce', 'Oyster Sauce', '蚝油'],
            ['chili-sauce', 'Chili Sauce', '辣椒酱'],
            ['sriracha', 'Sriracha', '是拉差辣椒酱'],
            ['vinegar', 'Vinegar', '醋'],
            ['seasoning-oil', 'Seasoning Oil', '调味油'],
            ['other-seasonings', 'Other Seasonings', '其他调味'],
        ];

        foreach ($categories as $i => [$slug, $en, $zh]) {
            $category = Category::updateOrCreate(
                ['slug' => $slug],
                ['status' => ProductStatus::Active, 'sort_order' => $i + 1],
            );

            $category->translations()->updateOrCreate(['locale' => 'en'], ['name' => $en]);
            $category->translations()->updateOrCreate(['locale' => 'zh_CN'], ['name' => $zh]);
        }
    }
}
