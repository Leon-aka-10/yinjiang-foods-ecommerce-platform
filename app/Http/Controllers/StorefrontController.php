<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;

class StorefrontController extends Controller
{
    public function home()
    {
        $categories = Category::where('status', ProductStatus::Active)
            ->whereNull('parent_id')
            ->with('translations')
            ->orderBy('sort_order')
            ->get();

        $featured = Product::active()
            ->with(['translations', 'images', 'variants.prices', 'category.translations'])
            ->latest('id')
            ->take(8)
            ->get();

        return view('storefront.home', compact('categories', 'featured'));
    }
}
