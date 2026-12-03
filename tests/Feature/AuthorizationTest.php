<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        Route::middleware(['web', 'auth', 'role:super-administrator'])
            ->get('/_test/admin', fn () => 'admin area');

        Route::middleware(['web', 'auth', 'permission:inventory.manage'])
            ->get('/_test/inventory', fn () => 'inventory area');
    }

    public function test_guests_are_redirected_from_admin_routes(): void
    {
        $this->get('/_test/admin')->assertRedirect('/login');
    }

    public function test_customers_cannot_access_admin_routes(): void
    {
        $customerRole = Role::where('slug', Role::CUSTOMER)->firstOrFail();
        $user = User::factory()->create(['role_id' => $customerRole->id]);

        $this->actingAs($user)->get('/_test/admin')->assertForbidden();
        $this->actingAs($user)->get('/_test/inventory')->assertForbidden();
    }

    public function test_super_administrators_can_access_admin_routes(): void
    {
        $role = Role::where('slug', Role::SUPER_ADMIN)->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)->get('/_test/admin')->assertOk();
        $this->actingAs($user)->get('/_test/inventory')->assertOk();
    }

    public function test_role_permissions_allow_scoped_access(): void
    {
        $role = Role::where('slug', Role::INVENTORY_MANAGER)->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)->get('/_test/inventory')->assertOk();
        $this->actingAs($user)->get('/_test/admin')->assertForbidden();
    }

    public function test_registration_creates_a_customer_profile_with_customer_role(): void
    {
        $this->post('/register', [
            'name' => 'Ama Mensah',
            'email' => 'ama@example.test',
            'password' => 'Password!1234',
            'password_confirmation' => 'Password!1234',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'ama@example.test')->firstOrFail();

        $this->assertNotNull($user->role);
        $this->assertSame(Role::CUSTOMER, $user->role->slug);
        $this->assertDatabaseHas('customers', [
            'user_id' => $user->id,
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
        ]);
    }

    public function test_inactive_users_are_blocked_from_admin_routes(): void
    {
        $role = Role::where('slug', Role::SUPER_ADMIN)->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id, 'is_active' => false]);

        $this->actingAs($user)->get('/_test/admin')->assertForbidden();
    }
}
