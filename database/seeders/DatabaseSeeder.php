<?php

namespace Database\Seeders;

use App\Domain\Identity\Enums\AccountType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// NOTE: deliberately NOT using WithoutModelEvents. HasPublicId relies on the `creating` event.
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CurrencySeeder::class,
            WarehouseSeeder::class,
            RoleSeeder::class,
            FinanceRoleSeeder::class,
            CategorySeeder::class,
        ]);

        if (app()->environment('local')) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@yinjiang.test'],
                [
                    'name' => 'Super Admin',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'account_type' => AccountType::Staff,
                ],
            );
            $admin->syncRoles('super_admin');

            // Dev-only placeholders. Delete once real data is imported.
            $this->call([SampleCatalogSeeder::class, ShippingZoneSeeder::class]);
        }
    }
}
