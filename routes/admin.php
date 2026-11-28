<?php

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Livewire\Admin\Categories\CategoryIndex;
use App\Livewire\Admin\Products\ProductForm;
use App\Livewire\Admin\Products\ProductIndex;
use Illuminate\Support\Facades\Route;

Route::middleware('role:super_admin|admin|sales_manager|inventory_manager|order_manager|finance_manager')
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

Route::middleware('permission:rfqs.view')->group(function () {
    Route::get('/rfqs', \App\Livewire\Admin\Rfqs\RfqIndex::class)->name('rfqs.index');
    Route::get('/rfqs/{rfq}', \App\Livewire\Admin\Rfqs\RfqShow::class)->name('rfqs.show');
});

Route::middleware('permission:customers.manage')->group(function () {
    Route::get('/customers', \App\Livewire\Admin\Customers\CustomerIndex::class)->name('customers.index');
});

Route::middleware('permission:rfqs.view')->group(function () {
    Route::get('/quotations/{quotation}', \App\Livewire\Admin\Quotations\QuotationShow::class)->name('quotations.show');
});

Route::middleware('permission:quotations.manage')->group(function () {
    Route::get('/quotations/{quotation}/edit', \App\Livewire\Admin\Quotations\QuotationEditor::class)->name('quotations.edit');
});

Route::middleware('permission:payments.view')->group(function () {
    Route::get('/payments', \App\Livewire\Admin\Payments\PaymentIndex::class)->name('payments.index');
    Route::get('/payments/{payment}', \App\Livewire\Admin\Payments\PaymentShow::class)->name('payments.show');
});

Route::middleware('permission:orders.view')->group(function () {
    Route::get('/orders', \App\Livewire\Admin\Orders\OrderIndex::class)->name('orders.index');
    Route::get('/orders/{order}', \App\Livewire\Admin\Orders\OrderShow::class)->name('orders.show');
});

Route::middleware('permission:inventory.manage')->group(function () {
    Route::get('/inventory', \App\Livewire\Admin\Inventory\InventoryIndex::class)->name('inventory.index');
});

Route::middleware('permission:reports.view')->group(function () {
    Route::get('/reports', \App\Livewire\Admin\Reports\SalesReports::class)->name('reports.index');
    Route::get('/reports/orders.csv', [\App\Http\Controllers\ReportExportController::class, 'orders'])->name('reports.orders-csv');
});
