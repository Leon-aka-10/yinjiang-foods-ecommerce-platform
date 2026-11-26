<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, config('commerce.locales'), true), 404);

    session(['locale' => $locale]);

    if ($user = auth()->user()) {
        $user->preference()->updateOrCreate([], ['locale' => $locale]);
    }

    return back();
})->name('locale.switch');
