<?php

use Illuminate\Support\Facades\Route;

Route::middleware('role:super_admin|admin|sales_manager|inventory_manager|order_manager')
    ->group(function () {
        Route::get('/', fn () => 'Admin dashboard (placeholder, built in Phase 2)')->name('dashboard');
    });
