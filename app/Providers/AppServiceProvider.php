<?php

namespace App\Providers;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Policies\OrderPolicy;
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

        // Models under app/Domain are not auto-discovered, so register policies explicitly.
        Gate::policy(Order::class, OrderPolicy::class);
    }
}
