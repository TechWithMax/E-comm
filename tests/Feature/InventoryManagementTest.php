<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AdminTestHelpers;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFoundation();
    }

    public function test_stock_can_be_received_and_is_recorded_in_history(): void
    {
        $admin = $this->inventoryManager();
        $variant = ProductVariant::factory()->create([
            'stock_quantity' => 5,
            'low_stock_threshold' => 5,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.inventory.adjust', $variant), [
                'quantity_change' => 10,
                'type' => InventoryMovement::TYPE_PURCHASE,
                'reference' => 'PO-1001',
                'note' => 'New season delivery',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(15, $variant->refresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'variant_id' => $variant->id,
            'user_id' => $admin->id,
            'type' => InventoryMovement::TYPE_PURCHASE,
            'quantity_change' => 10,
            'quantity_before' => 5,
            'quantity_after' => 15,
            'reference' => 'PO-1001',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'inventory.adjusted',
            'auditable_id' => $variant->id,
        ]);
    }

    public function test_stock_cannot_be_reduced_below_zero(): void
    {
        $admin = $this->inventoryManager();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 3]);

        $this->actingAs($admin)
            ->post(route('admin.inventory.adjust', $variant), [
                'quantity_change' => -5,
                'type' => InventoryMovement::TYPE_ADJUSTMENT,
                'note' => 'Recount',
            ])
            ->assertSessionHasErrors('quantity_change');

        $this->assertSame(3, $variant->refresh()->stock_quantity);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_damage_adjustments_must_reduce_stock(): void
    {
        $admin = $this->inventoryManager();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 5]);

        $this->actingAs($admin)
            ->post(route('admin.inventory.adjust', $variant), [
                'quantity_change' => 2,
                'type' => InventoryMovement::TYPE_DAMAGE,
                'note' => 'Water damage',
            ])
            ->assertSessionHasErrors('quantity_change');

        $this->assertSame(5, $variant->refresh()->stock_quantity);
    }

    public function test_zero_quantity_adjustments_are_rejected(): void
    {
        $admin = $this->inventoryManager();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 5]);

        $this->actingAs($admin)
            ->post(route('admin.inventory.adjust', $variant), [
                'quantity_change' => 0,
                'type' => InventoryMovement::TYPE_ADJUSTMENT,
                'note' => 'No change',
            ])
            ->assertSessionHasErrors('quantity_change');

        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_order_managers_cannot_adjust_stock(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 5]);

        $this->actingAs($this->orderManager())
            ->post(route('admin.inventory.adjust', $variant), [
                'quantity_change' => 1,
                'type' => InventoryMovement::TYPE_PURCHASE,
                'note' => 'Trying to help',
            ])
            ->assertForbidden();

        $this->assertSame(5, $variant->refresh()->stock_quantity);
    }

    public function test_store_administrators_can_adjust_stock(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 1]);

        $this->actingAs($this->storeAdmin())
            ->post(route('admin.inventory.adjust', $variant), [
                'quantity_change' => 4,
                'type' => InventoryMovement::TYPE_RETURN,
                'note' => 'Customer return',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(5, $variant->refresh()->stock_quantity);
    }

    public function test_low_stock_and_out_of_stock_filters_return_matching_variants(): void
    {
        $admin = $this->inventoryManager();

        $low = ProductVariant::factory()->create(['stock_quantity' => 2, 'low_stock_threshold' => 5]);
        $out = ProductVariant::factory()->create(['stock_quantity' => 0, 'low_stock_threshold' => 5]);
        $healthy = ProductVariant::factory()->create(['stock_quantity' => 50, 'low_stock_threshold' => 5]);

        $this->actingAs($admin)
            ->get(route('admin.inventory.index', ['stock' => 'low']))
            ->assertOk()
            ->assertSee($low->sku)
            ->assertDontSee($healthy->sku);

        $this->actingAs($admin)
            ->get(route('admin.inventory.index', ['stock' => 'out']))
            ->assertOk()
            ->assertSee($out->sku)
            ->assertDontSee($healthy->sku);
    }

    public function test_stock_history_can_be_filtered_by_variant(): void
    {
        $admin = $this->inventoryManager();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 1]);
        $other = ProductVariant::factory()->create(['stock_quantity' => 1]);

        $this->actingAs($admin)->post(route('admin.inventory.adjust', $variant), [
            'quantity_change' => 7,
            'type' => InventoryMovement::TYPE_PURCHASE,
            'note' => 'Restock',
        ]);
        $this->actingAs($admin)->post(route('admin.inventory.adjust', $other), [
            'quantity_change' => 9,
            'type' => InventoryMovement::TYPE_PURCHASE,
            'note' => 'Different restock',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.inventory.history', ['variant_id' => $variant->id]))
            ->assertOk()
            ->assertViewHas('movements', function ($movements) use ($variant) {
                return $movements->total() === 1
                    && $movements->first()->variant_id === $variant->id;
            });
    }
}
