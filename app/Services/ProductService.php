<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductService
{
    public function __construct(
        private InventoryService $inventoryService,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $images
     */
    public function create(array $data, array $images, ?User $user = null): Product
    {
        return DB::transaction(function () use ($data, $images, $user) {
            $variants = $data['variants'];
            unset($data['variants'], $data['images'], $data['images_to_delete'], $data['primary_image_id']);

            $this->assertUniqueCombinations($variants);

            if (($data['status'] ?? null) === Product::STATUS_ACTIVE && blank($data['published_at'] ?? null)) {
                $data['published_at'] = now();
            }

            $product = Product::create($data);
            $this->storeImages($product, $images, $user);
            $this->createVariants($product, $variants, $user);

            $this->auditLogger->log('product.created', $product, [], [
                'name' => $product->name,
                'sku' => $product->sku,
                'status' => $product->status,
                'variants' => count($variants),
            ], $user);

            return $product->load(['images', 'variants.size', 'variants.colour', 'category', 'brand']);
        });
    }

    /**
     * @param  array<int, UploadedFile>  $images
     */
    public function update(Product $product, array $data, array $images, ?User $user = null): Product
    {
        return DB::transaction(function () use ($product, $data, $images, $user) {
            $variants = $data['variants'];
            $imagesToDelete = $data['images_to_delete'] ?? [];
            $primaryImageId = $data['primary_image_id'] ?? null;
            unset($data['variants'], $data['images'], $data['images_to_delete'], $data['primary_image_id']);

            $this->assertUniqueCombinations($variants, $product);
            $oldValues = $product->only(['name', 'sku', 'price', 'status', 'category_id', 'brand_id']);

            if (($data['status'] ?? null) === Product::STATUS_ACTIVE && blank($product->published_at)) {
                $data['published_at'] = now();
            }

            $product->update($data);
            $this->deleteImages($product, $imagesToDelete);
            $this->storeImages($product, $images, $user);
            $this->syncVariants($product, $variants, $user);
            $this->setPrimaryImage($product, $primaryImageId);

            $this->auditLogger->log('product.updated', $product, $oldValues, $product->only([
                'name', 'sku', 'price', 'status', 'category_id', 'brand_id',
            ]), $user);

            return $product->refresh()->load(['images', 'variants.size', 'variants.colour', 'category', 'brand']);
        });
    }

    public function delete(Product $product, ?User $user = null): void
    {
        DB::transaction(function () use ($product, $user) {
            $this->auditLogger->log('product.deleted', $product, $product->only(['name', 'sku', 'status']), [], $user);
            $product->delete();
        });
    }

    private function createVariants(Product $product, array $variants, ?User $user): void
    {
        foreach ($variants as $variant) {
            $initialStock = (int) ($variant['initial_stock'] ?? 0);
            unset($variant['id'], $variant['initial_stock']);

            $variant = $product->variants()->create([
                ...$variant,
                'stock_quantity' => 0,
            ]);

            $this->inventoryService->recordInitial($variant, $initialStock, $user);
        }
    }

    private function syncVariants(Product $product, array $variants, ?User $user): void
    {
        $existing = $product->variants()->get()->keyBy('id');
        $keptIds = [];

        foreach ($variants as $variantData) {
            $id = $variantData['id'] ?? null;
            unset($variantData['id']);

            if ($id) {
                $variant = $existing->get((int) $id);

                if (! $variant) {
                    throw ValidationException::withMessages([
                        'variants' => 'One of the variants does not belong to this product.',
                    ]);
                }

                unset($variantData['initial_stock']);
                $variant->update($variantData);
                $keptIds[] = $variant->id;

                continue;
            }

            $initialStock = (int) ($variantData['initial_stock'] ?? 0);
            unset($variantData['initial_stock']);
            $variant = $product->variants()->create([...$variantData, 'stock_quantity' => 0]);
            $this->inventoryService->recordInitial($variant, $initialStock, $user);
            $keptIds[] = $variant->id;
        }

        $removed = $existing->except($keptIds);

        foreach ($removed as $variant) {
            if ($variant->inventoryMovements()->exists()) {
                throw ValidationException::withMessages([
                    'variants' => "The variant {$variant->sku} has inventory history and cannot be removed. Mark it inactive instead.",
                ]);
            }

            $variant->delete();
        }
    }

    /**
     * @param  array<int, UploadedFile>  $images
     */
    private function storeImages(Product $product, array $images, ?User $user): void
    {
        if ($images === []) {
            return;
        }

        $hasPrimary = $product->images()->where('is_primary', true)->exists();
        $order = (int) $product->images()->max('sort_order');

        foreach ($images as $image) {
            $order++;
            $path = $image->store('products/'.$product->id, 'public');

            $product->images()->create([
                'path' => $path,
                'alt_text' => $product->name,
                'sort_order' => $order,
                'is_primary' => ! $hasPrimary,
            ]);

            $hasPrimary = true;
        }

        $this->auditLogger->log('product.images_added', $product, [], ['count' => count($images)], $user);
    }

    private function deleteImages(Product $product, array $imageIds): void
    {
        if ($imageIds === []) {
            return;
        }

        $images = $product->images()->whereIn('id', $imageIds)->get();

        foreach ($images as $image) {
            Storage::disk('public')->delete($image->path);
            $image->delete();
        }

        $this->ensurePrimaryImage($product);
    }

    private function setPrimaryImage(Product $product, ?int $primaryImageId): void
    {
        if (! $primaryImageId) {
            $this->ensurePrimaryImage($product);

            return;
        }

        $image = $product->images()->whereKey($primaryImageId)->first();

        if (! $image) {
            throw ValidationException::withMessages([
                'primary_image_id' => 'Choose a primary image that belongs to this product.',
            ]);
        }

        $product->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);
    }

    private function ensurePrimaryImage(Product $product): void
    {
        if ($product->images()->where('is_primary', true)->exists()) {
            return;
        }

        $first = $product->images()->orderBy('sort_order')->orderBy('id')->first();
        $first?->update(['is_primary' => true]);
    }

    private function assertUniqueCombinations(array $variants, ?Product $product = null): void
    {
        $seen = [];

        foreach ($variants as $variant) {
            $key = ($variant['size_id'] ?? 'none').'-'.($variant['colour_id'] ?? 'none');

            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'variants' => 'Each size and colour combination can only appear once.',
                ]);
            }

            $seen[$key] = true;
        }

        if (! $product) {
            return;
        }

        foreach ($variants as $variant) {
            $query = $product->variants()
                ->where('size_id', $variant['size_id'] ?? null)
                ->where('colour_id', $variant['colour_id'] ?? null);

            if (! empty($variant['id'])) {
                $query->whereKeyNot($variant['id']);
            }

            if ($query->exists()) {
                throw ValidationException::withMessages([
                    'variants' => 'A variant with this size and colour already exists for the product.',
                ]);
            }
        }
    }
}
