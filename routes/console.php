<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('orders:release-expired')->everyFiveMinutes()->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('quotations:expire')->dailyAt('00:10')->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('inventory:low-stock-digest')->dailyAt('07:00')->withoutOverlapping();
