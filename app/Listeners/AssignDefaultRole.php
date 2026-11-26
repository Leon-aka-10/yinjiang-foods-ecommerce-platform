<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Registered;

class AssignDefaultRole
{
    public function handle(Registered $event): void
    {
        $user = $event->user;

        $user->assignRole('retail_customer');

        $user->preference()->firstOrCreate([], [
            'locale' => session('locale', config('commerce.default_locale')),
            'currency' => config('commerce.default_currency'),
            'timezone' => 'UTC',
        ]);
    }
}
