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
Route::view('/wholesale', 'storefront.wholesale')->name('wholesale');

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
