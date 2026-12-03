<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'View dashboard', 'slug' => 'dashboard.view', 'group' => 'Dashboard'],
            ['name' => 'View products', 'slug' => 'products.view', 'group' => 'Products'],
            ['name' => 'Manage products', 'slug' => 'products.manage', 'group' => 'Products'],
            ['name' => 'Manage categories', 'slug' => 'categories.manage', 'group' => 'Products'],
            ['name' => 'Manage brands', 'slug' => 'brands.manage', 'group' => 'Products'],
            ['name' => 'View inventory', 'slug' => 'inventory.view', 'group' => 'Inventory'],
            ['name' => 'Manage inventory', 'slug' => 'inventory.manage', 'group' => 'Inventory'],
            ['name' => 'View orders', 'slug' => 'orders.view', 'group' => 'Orders'],
            ['name' => 'Manage orders', 'slug' => 'orders.manage', 'group' => 'Orders'],
            ['name' => 'View customers', 'slug' => 'customers.view', 'group' => 'Customers'],
            ['name' => 'Manage customers', 'slug' => 'customers.manage', 'group' => 'Customers'],
            ['name' => 'View payments', 'slug' => 'payments.view', 'group' => 'Payments'],
            ['name' => 'Refund payments', 'slug' => 'payments.refund', 'group' => 'Payments'],
            ['name' => 'Manage coupons', 'slug' => 'coupons.manage', 'group' => 'Marketing'],
            ['name' => 'Manage shipping', 'slug' => 'shipping.manage', 'group' => 'Shipping'],
            ['name' => 'View reports', 'slug' => 'reports.view', 'group' => 'Reports'],
            ['name' => 'Manage settings', 'slug' => 'settings.manage', 'group' => 'Settings'],
            ['name' => 'Manage users and roles', 'slug' => 'users.manage', 'group' => 'Users'],
            ['name' => 'View audit logs', 'slug' => 'audit.view', 'group' => 'Security'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['slug' => $permission['slug']], $permission);
        }

        $roles = [
            [
                'name' => 'Super Administrator',
                'slug' => Role::SUPER_ADMIN,
                'description' => 'Full access to every part of the store and administration.',
                'is_system' => true,
                'permissions' => '*',
            ],
            [
                'name' => 'Store Administrator',
                'slug' => Role::STORE_ADMIN,
                'description' => 'Runs the store day to day, excluding staff and security administration.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'products.view', 'products.manage', 'categories.manage',
                    'brands.manage', 'inventory.view', 'inventory.manage', 'orders.view',
                    'orders.manage', 'customers.view', 'customers.manage', 'payments.view',
                    'coupons.manage', 'shipping.manage', 'reports.view', 'settings.manage',
                ],
            ],
            [
                'name' => 'Inventory Manager',
                'slug' => Role::INVENTORY_MANAGER,
                'description' => 'Maintains product stock levels and inventory history.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'products.view', 'inventory.view', 'inventory.manage', 'reports.view',
                ],
            ],
            [
                'name' => 'Order Manager',
                'slug' => Role::ORDER_MANAGER,
                'description' => 'Processes orders, deliveries and customer order enquiries.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'orders.view', 'orders.manage', 'customers.view',
                    'payments.view', 'shipping.manage', 'reports.view',
                ],
            ],
            [
                'name' => 'Customer',
                'slug' => Role::CUSTOMER,
                'description' => 'Registered store customer.',
                'is_system' => true,
                'permissions' => [],
            ],
        ];

        foreach ($roles as $data) {
            $permissionsList = $data['permissions'];
            unset($data['permissions']);

            $role = Role::updateOrCreate(['slug' => $data['slug']], $data);

            if ($permissionsList === '*') {
                $role->permissions()->sync(Permission::pluck('id'));
            } else {
                $role->permissions()->sync(
                    Permission::whereIn('slug', $permissionsList)->pluck('id')
                );
            }
        }
    }
}
