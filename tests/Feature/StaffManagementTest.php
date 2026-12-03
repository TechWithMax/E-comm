<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\AdminTestHelpers;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFoundation();
    }

    public function test_a_super_administrator_can_create_a_team_member(): void
    {
        $admin = $this->superAdmin();
        $inventoryRole = Role::where('slug', Role::INVENTORY_MANAGER)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Ama Mensah',
                'email' => 'ama@maison.local',
                'role_id' => $inventoryRole->id,
                'password' => 'StrongPass!2026',
                'password_confirmation' => 'StrongPass!2026',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'ama@maison.local')->firstOrFail();

        $this->assertSame($inventoryRole->id, $user->role_id);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('StrongPass!2026', $user->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.created']);
    }

    public function test_creating_a_customer_also_creates_the_customer_profile(): void
    {
        $customerRole = Role::where('slug', Role::CUSTOMER)->firstOrFail();

        $this->actingAs($this->superAdmin())
            ->post(route('admin.users.store'), [
                'name' => 'Kofi Boateng',
                'email' => 'kofi@example.com',
                'role_id' => $customerRole->id,
                'password' => 'StrongPass!2026',
                'password_confirmation' => 'StrongPass!2026',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', ['email' => 'kofi@example.com']);
    }

    public function test_team_member_passwords_must_meet_the_minimum_length(): void
    {
        $role = Role::where('slug', Role::INVENTORY_MANAGER)->firstOrFail();

        $this->actingAs($this->superAdmin())
            ->post(route('admin.users.store'), [
                'name' => 'Short Password',
                'email' => 'short@maison.local',
                'role_id' => $role->id,
                'password' => 'short',
                'password_confirmation' => 'short',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'short@maison.local']);
    }

    public function test_store_administrators_cannot_manage_team_members(): void
    {
        $this->actingAs($this->storeAdmin())->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->storeAdmin())->get(route('admin.users.create'))->assertForbidden();
    }

    public function test_staff_access_can_be_updated_without_changing_the_password(): void
    {
        $admin = $this->superAdmin();
        $role = Role::where('slug', Role::ORDER_MANAGER)->firstOrFail();
        $staff = $this->inventoryManager(['password' => 'OldPassword!2026']);
        $originalHash = $staff->password;

        $this->actingAs($admin)
            ->put(route('admin.users.update', $staff), [
                'name' => 'Updated Name',
                'email' => $staff->email,
                'role_id' => $role->id,
                'password' => '',
                'password_confirmation' => '',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertSame('Updated Name', $staff->name);
        $this->assertSame($role->id, $staff->role_id);
        $this->assertSame($originalHash, $staff->password);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.updated']);
    }

    public function test_a_super_administrator_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->superAdmin();
        $superRole = Role::where('slug', Role::SUPER_ADMIN)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role_id' => $superRole->id,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_the_last_active_super_administrator_cannot_be_demoted(): void
    {
        $admin = $this->superAdmin();
        $storeRole = Role::where('slug', Role::STORE_ADMIN)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role_id' => $storeRole->id,
                'password' => '',
                'password_confirmation' => '',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role_id');

        $this->assertTrue($admin->refresh()->isSuperAdmin());
    }

    public function test_a_super_administrator_can_be_demoted_when_another_remains(): void
    {
        $admin = $this->superAdmin();
        $second = $this->superAdmin();
        $storeRole = Role::where('slug', Role::STORE_ADMIN)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $second), [
                'name' => $second->name,
                'email' => $second->email,
                'role_id' => $storeRole->id,
                'password' => '',
                'password_confirmation' => '',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($second->refresh()->hasRole(Role::STORE_ADMIN));
    }

    public function test_super_administrators_can_reset_another_users_password(): void
    {
        $admin = $this->superAdmin();
        $staff = $this->inventoryManager();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $staff), [
                'name' => $staff->name,
                'email' => $staff->email,
                'role_id' => $staff->role_id,
                'password' => 'BrandNewPass!2026',
                'password_confirmation' => 'BrandNewPass!2026',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('BrandNewPass!2026', $staff->refresh()->password));
    }
}
