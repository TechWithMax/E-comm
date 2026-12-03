<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InventoryAdjustmentRequest;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q'));
        $stock = (string) $request->input('stock');
        $productId = $request->integer('product_id') ?: null;

        $variants = ProductVariant::query()
            ->with(['product.category', 'size', 'colour'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($query) => $query
                    ->where('sku', 'ilike', "%{$search}%")
                    ->orWhereHas('product', fn ($query) => $query->where('name', 'ilike', "%{$search}%")));
            })
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->when($stock === 'low', fn ($query) => $query->lowStock())
            ->when($stock === 'out', fn ($query) => $query->outOfStock())
            ->orderBy('stock_quantity')
            ->orderBy('sku')
            ->paginate(20)
            ->withQueryString();

        $base = ProductVariant::query()->where('is_active', true);

        return view('admin.inventory.index', [
            'variants' => $variants,
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
            'search' => $search,
            'stock' => $stock,
            'productId' => $productId,
            'stats' => [
                'total' => (clone $base)->count(),
                'low' => (clone $base)->lowStock()->count(),
                'out' => (clone $base)->outOfStock()->count(),
                'units' => (int) (clone $base)->sum('stock_quantity'),
            ],
        ]);
    }

    public function history(Request $request): View
    {
        $type = (string) $request->input('type');
        $variantId = $request->integer('variant_id') ?: null;

        $movements = InventoryMovement::query()
            ->with(['variant.product', 'variant.size', 'variant.colour', 'user'])
            ->when($variantId, fn ($query) => $query->where('variant_id', $variantId))
            ->when(array_key_exists($type, InventoryMovement::types()), fn ($query) => $query->where('type', $type))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.inventory.history', [
            'movements' => $movements,
            'type' => $type,
            'variantId' => $variantId,
            'types' => InventoryMovement::types(),
        ]);
    }

    public function adjust(InventoryAdjustmentRequest $request, ProductVariant $variant): RedirectResponse
    {
        $this->inventoryService->adjust(
            $variant,
            (int) $request->validated('quantity_change'),
            $request->validated('type'),
            $request->validated('note'),
            $request->user(),
            $request->validated('reference'),
        );

        return back()->with('success', "Stock updated for {$variant->sku}.");
    }
}
