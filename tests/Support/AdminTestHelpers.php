<?php

namespace Tests\Support;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\CatalogReferenceSeeder;
use Database\Seeders\RolePermissionSeeder;

trait AdminTestHelpers
{
    protected function seedFoundation(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(CatalogReferenceSeeder::class);
    }

    protected function userWithRole(string $roleSlug, array $attributes = []): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    protected function superAdmin(array $attributes = []): User
    {
        return $this->userWithRole(Role::SUPER_ADMIN, $attributes);
    }

    protected function storeAdmin(array $attributes = []): User
    {
        return $this->userWithRole(Role::STORE_ADMIN, $attributes);
    }

    protected function inventoryManager(array $attributes = []): User
    {
        return $this->userWithRole(Role::INVENTORY_MANAGER, $attributes);
    }

    protected function orderManager(array $attributes = []): User
    {
        return $this->userWithRole(Role::ORDER_MANAGER, $attributes);
    }

    protected function customer(array $attributes = []): User
    {
        return $this->userWithRole(Role::CUSTOMER, $attributes);
    }
}
