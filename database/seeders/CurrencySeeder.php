<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'minor_unit' => 2],
            ['code' => 'CNY', 'name' => 'Chinese Yuan', 'symbol' => '¥', 'minor_unit' => 2],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'minor_unit' => 2],
            ['code' => 'GBP', 'name' => 'Pound Sterling', 'symbol' => '£', 'minor_unit' => 2],
            ['code' => 'NGN', 'name' => 'Nigerian Naira', 'symbol' => '₦', 'minor_unit' => 2],
        ];

        DB::table('currencies')->upsert(
            array_map(fn ($r) => $r + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()], $rows),
            ['code'],
            ['name', 'symbol', 'minor_unit', 'is_active', 'updated_at'],
        );
    }
}
