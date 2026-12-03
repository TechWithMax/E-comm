<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Colour;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AdminTestHelpers;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFoundation();
    }

    public function test_a_category_can_be_created_with_an_automatic_slug(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'New Arrivals',
            'description' => 'The latest pieces.',
            'is_active' => '1',
            'sort_order' => 5,
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'New Arrivals',
            'slug' => 'new-arrivals',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.created']);
    }

    public function test_deleting_a_category_with_products_requires_reassignment(): void
    {
        $admin = $this->superAdmin();
        $oldCategory = Category::factory()->create();
        $destination = Category::factory()->create();
        $product = Product::factory()->for($oldCategory)->create();

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $oldCategory))
            ->assertSessionHasErrors('reassign_to');

        $this->assertDatabaseHas('categories', ['id' => $oldCategory->id]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $oldCategory), ['reassign_to' => $destination->id])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $oldCategory->id]);
        $this->assertSame($destination->id, $product->refresh()->category_id);
    }

    public function test_a_category_cannot_be_moved_below_its_own_child(): void
    {
        $admin = $this->superAdmin();
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        $this->actingAs($admin)->put(route('admin.categories.update', $parent), [
            'name' => $parent->name,
            'parent_id' => $child->id,
            'is_active' => '1',
            'sort_order' => 0,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_deleting_a_brand_keeps_products_and_clears_the_brand(): void
    {
        $admin = $this->superAdmin();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create(['brand_id' => $brand->id]);

        $this->actingAs($admin)
            ->delete(route('admin.brands.destroy', $brand))
            ->assertRedirect(route('admin.brands.index'));

        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
        $this->assertNull($product->refresh()->brand_id);
    }

    public function test_sizes_and_colours_used_by_variants_cannot_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $variant = ProductVariant::factory()->create([
            'size_id' => Size::where('code', 'M')->firstOrFail()->id,
            'colour_id' => Colour::where('name', 'Black')->firstOrFail()->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.sizes.destroy', $variant->size_id))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete(route('admin.colours.destroy', $variant->colour_id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('sizes', ['id' => $variant->size_id]);
        $this->assertDatabaseHas('colours', ['id' => $variant->colour_id]);
    }

    public function test_a_product_can_be_created_with_variants_and_opening_stock(): void
    {
        $admin = $this->superAdmin();
        $category = Category::factory()->create();
        $size = Size::where('code', 'M')->firstOrFail();
        $colour = Colour::where('name', 'Black')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            ...$this->productPayload($category),
            'variants' => [[
                'size_id' => $size->id,
                'colour_id' => $colour->id,
                'sku' => 'TEE-BLK-M',
                'price' => '',
                'low_stock_threshold' => 3,
                'initial_stock' => 12,
                'is_active' => '1',
            ]],
        ]);

        $response->assertSessionHasNoErrors();

        $product = Product::where('sku', 'TEST-001')->firstOrFail();
        $variant = $product->variants()->firstOrFail();

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertSame(12, $variant->stock_quantity);
        $this->assertSame('TEE-BLK-M', $variant->sku);
        $this->assertDatabaseHas('inventory_movements', [
            'variant_id' => $variant->id,
            'type' => InventoryMovement::TYPE_INITIAL,
            'quantity_change' => 12,
            'quantity_before' => 0,
            'quantity_after' => 12,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.created']);
        $this->assertSame('test-product', $product->slug);
    }

    public function test_a_product_requires_at_least_one_variant(): void
    {
        $admin = $this->superAdmin();
        $category = Category::factory()->create();

        $this->actingAs($admin)->post(route('admin.products.store'), [
            ...$this->productPayload($category),
            'variants' => [],
        ])->assertSessionHasErrors('variants');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_duplicate_size_and_colour_combinations_are_rejected(): void
    {
        $admin = $this->superAdmin();
        $category = Category::factory()->create();
        $size = Size::where('code', 'S')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.products.store'), [
            ...$this->productPayload($category),
            'variants' => [
                $this->variantPayload('SKU-ONE', $size->id),
                $this->variantPayload('SKU-TWO', $size->id),
            ],
        ])->assertSessionHasErrors('variants');

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_variants', 0);
    }

    public function test_product_editing_cannot_change_stock_directly(): void
    {
        $admin = $this->superAdmin();
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock_quantity' => 8,
            'size_id' => Size::where('code', 'L')->firstOrFail()->id,
        ]);

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            ...$this->productPayload($product->category),
            'variants' => [[
                'id' => $variant->id,
                'size_id' => $variant->size_id,
                'colour_id' => $variant->colour_id,
                'sku' => $variant->sku,
                'price' => '',
                'low_stock_threshold' => 5,
                'initial_stock' => 999,
                'is_active' => '1',
            ]],
        ])->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame(8, $variant->refresh()->stock_quantity);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_product_images_are_stored_on_the_public_disk(): void
    {
        Storage::fake('public');
        $admin = $this->superAdmin();
        $category = Category::factory()->create();
        $size = Size::where('code', 'OS')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.products.store'), [
            ...$this->productPayload($category),
            'images' => [UploadedFile::fake()->image('look.jpg', 600, 800)],
            'variants' => [$this->variantPayload('IMAGE-001', $size->id)],
        ])->assertRedirect();

        $image = ProductImage::firstOrFail();

        $this->assertTrue($image->is_primary);
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_products_can_be_archived(): void
    {
        $admin = $this->superAdmin();
        $product = Product::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.deleted']);
    }

    public function test_inventory_managers_cannot_post_new_products(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->inventoryManager())
            ->post(route('admin.products.store'), [
                ...$this->productPayload($category),
                'variants' => [$this->variantPayload('DENIED-001', null)],
            ])
            ->assertForbidden();
    }

    private function productPayload(Category $category): array
    {
        return [
            'category_id' => $category->id,
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'price' => '450.00',
            'status' => Product::STATUS_ACTIVE,
            'low_stock_threshold' => 5,
        ];
    }

    private function variantPayload(string $sku, ?int $sizeId): array
    {
        return [
            'size_id' => $sizeId,
            'colour_id' => null,
            'sku' => $sku,
            'price' => '',
            'low_stock_threshold' => 5,
            'initial_stock' => 0,
            'is_active' => '1',
        ];
    }
}
