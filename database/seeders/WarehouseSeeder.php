<?php

namespace Database\Seeders;

use App\Domain\Inventory\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        Warehouse::firstOrCreate(
            ['code' => 'MAIN'],
            ['name' => 'Main warehouse', 'country_code' => 'CN', 'is_default' => true],
        );
    }
}
