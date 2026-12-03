<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AdminTestHelpers;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFoundation();
    }

    public function test_guests_are_redirected_from_the_admin_area(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_customers_cannot_access_the_admin_area(): void
    {
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
    }

    public function test_super_administrators_can_open_the_dashboard_and_team_management(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Good');
        $this->actingAs($admin)->get('/admin/team')->assertOk()->assertSee($admin->email);
    }

    public function test_store_administrators_can_manage_the_catalogue_but_not_team_access(): void
    {
        $admin = $this->storeAdmin();

        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/products/create')->assertOk();
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->actingAs($admin)->get('/admin/team')->assertForbidden();
    }

    public function test_inventory_managers_can_view_stock_but_cannot_create_products(): void
    {
        $admin = $this->inventoryManager();

        $this->actingAs($admin)->get('/admin/inventory')->assertOk();
        $this->actingAs($admin)->get('/admin/inventory/history')->assertOk();
        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/products/create')->assertForbidden();
    }

    public function test_order_managers_have_dashboard_access_but_no_catalogue_tools_yet(): void
    {
        $admin = $this->orderManager();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/inventory')->assertForbidden();
        $this->actingAs($admin)->get('/admin/products')->assertForbidden();
    }

    public function test_inactive_staff_are_blocked(): void
    {
        $admin = $this->userWithRole(Role::SUPER_ADMIN, ['is_active' => false]);

        $this->actingAs($admin)->get('/admin')->assertForbidden();
    }

    public function test_dashboard_redirects_administrators_to_the_admin_home(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_dashboard_stays_available_for_customers(): void
    {
        $this->actingAs($this->customer())
            ->get('/dashboard')
            ->assertOk();
    }
}
