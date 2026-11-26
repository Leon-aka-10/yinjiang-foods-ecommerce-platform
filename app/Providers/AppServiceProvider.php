<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Super administrators pass every authorization check.
        Gate::before(fn ($user) => $user->hasRole('super_admin') ? true : null);
    }
}
