<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'products.view', 'products.manage', 'categories.manage',
            'customers.manage', 'wholesale.approve',
            'rfqs.view', 'rfqs.manage', 'quotations.manage',
            'orders.view', 'orders.manage', 'shipments.manage',
            'payments.view', 'payments.verify', 'refunds.manage',
            'inventory.manage', 'content.manage', 'reports.view',
            'users.manage', 'roles.manage', 'settings.manage',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $matrix = [
            'retail_customer' => [],
            'wholesale_customer' => [],
            'sales_manager' => [
                'products.view', 'customers.manage', 'wholesale.approve', 'rfqs.view', 'rfqs.manage',
                'quotations.manage', 'orders.view', 'reports.view',
            ],
            'inventory_manager' => ['products.view', 'products.manage', 'categories.manage', 'inventory.manage', 'reports.view'],
            'order_manager' => ['orders.view', 'orders.manage', 'shipments.manage', 'payments.view', 'inventory.manage'],
            // Admin: everything except role/security configuration.
            'admin' => array_values(array_diff($permissions, ['roles.manage', 'settings.manage'])),
            // super_admin passes via Gate::before, but we also grant everything explicitly.
            'super_admin' => $permissions,
        ];

        foreach ($matrix as $role => $perms) {
            Role::findOrCreate($role, 'web')->syncPermissions($perms);
        }
    }
}
