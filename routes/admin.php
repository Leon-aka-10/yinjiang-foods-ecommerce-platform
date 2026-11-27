<?php

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Livewire\Admin\Categories\CategoryIndex;
use App\Livewire\Admin\Products\ProductForm;
use App\Livewire\Admin\Products\ProductIndex;
use Illuminate\Support\Facades\Route;

Route::middleware('role:super_admin|admin|sales_manager|inventory_manager|order_manager')
    ->group(function () {
        Route::get('/', fn () => view('admin.dashboard', [
            'products' => Product::count(),
            'activeProducts' => Product::active()->count(),
            'categories' => Category::count(),
        ]))->name('dashboard');
    });

Route::middleware('permission:products.manage')->group(function () {
    Route::get('/products', ProductIndex::class)->name('products.index');
    Route::get('/products/create', ProductForm::class)->name('products.create');
    Route::get('/products/{product}/edit', ProductForm::class)->name('products.edit');
});

Route::middleware('permission:categories.manage')->group(function () {
    Route::get('/categories', CategoryIndex::class)->name('categories.index');
});

Route::middleware('permission:shipments.manage')->group(function () {
    Route::get('/shipping', \App\Livewire\Admin\Shipping\ShippingZones::class)->name('shipping.index');
});
