<?php

use Illuminate\Support\Facades\Route;


Route::post('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, config('commerce.locales'), true), 404);

    session(['locale' => $locale]);

    if ($user = auth()->user()) {
        $user->preference()->updateOrCreate([], ['locale' => $locale]);
    }

    return back();
})->name('locale.switch');

// ---- Storefront (Phase 2) ----
Route::get('/', [\App\Http\Controllers\StorefrontController::class, 'home'])->name('home');
Route::get('/products', \App\Livewire\Storefront\ProductIndex::class)->name('products.index');
Route::get('/products/{slug}', \App\Livewire\Storefront\ProductShow::class)->name('products.show');

Route::post('/currency/{code}', function (string $code) {
    $code = strtoupper($code);
    abort_unless(array_key_exists($code, config('commerce.currencies')), 404);

    session(['currency' => $code]);

    if ($user = auth()->user()) {
        $user->preference()->updateOrCreate([], ['currency' => $code]);
    }

    return back();
})->name('currency.switch');

Route::post('/account/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('store.logout');

// ---- Cart and checkout (Phase 3) ----
Route::get('/cart', \App\Livewire\Storefront\CartPage::class)->name('cart');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/checkout', \App\Livewire\Storefront\Checkout::class)->name('checkout');
    Route::get('/account/addresses', \App\Livewire\Account\AddressBook::class)->name('account.addresses');
    Route::get('/account/orders', \App\Livewire\Account\OrderIndex::class)->name('account.orders');
    Route::get('/account/orders/{order}', \App\Livewire\Account\OrderShow::class)->name('account.orders.show');
});

// ---- Wholesale RFQ (Phase 4) ----
Route::redirect('/wholesale', '/rfq/new')->name('wholesale');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/rfq/new', \App\Livewire\Account\RfqForm::class)->name('rfq.create');
    Route::get('/account/rfqs', \App\Livewire\Account\RfqIndex::class)->name('account.rfqs');
    Route::get('/account/rfqs/{rfq}', \App\Livewire\Account\RfqShow::class)->name('account.rfqs.show');
});

Route::get('/documents/quotations/{quotation}/pdf', [\App\Http\Controllers\QuotationDocumentController::class, 'pdf'])
    ->middleware(['auth', 'verified'])
    ->name('documents.quotations.pdf');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/account/quotations/{quotation}', \App\Livewire\Account\QuotationShow::class)->name('account.quotations.show');
});

// ---- Payment documents (Phase 5) ----
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/documents/payment-proofs/{proof}', [\App\Http\Controllers\PaymentDocumentController::class, 'proof'])->name('documents.payment-proofs.show');
    Route::get('/documents/orders/{order}/invoice', [\App\Http\Controllers\OrderDocumentController::class, 'invoice'])->name('documents.orders.invoice');
    Route::get('/documents/orders/{order}/proforma', [\App\Http\Controllers\OrderDocumentController::class, 'proforma'])->name('documents.orders.proforma');
});

Route::get('/documents/shipment-documents/{document}', [\App\Http\Controllers\ShipmentDocumentController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('documents.shipment-documents.show');
