<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Colour;
use App\Models\Product;
use App\Models\Size;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q'));
        $status = (string) $request->input('status');
        $categoryId = $request->integer('category_id') ?: null;
        $stock = (string) $request->input('stock');

        $products = Product::query()
            ->with(['category', 'brand', 'primaryImage', 'variants'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($query) => $query
                    ->where('name', 'ilike', "%{$search}%")
                    ->orWhere('sku', 'ilike', "%{$search}%"));
            })
            ->when(array_key_exists($status, Product::statuses()), fn ($query) => $query->where('status', $status))
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($stock === 'low', fn ($query) => $query->whereHas('variants', fn ($query) => $query->lowStock()))
            ->when($stock === 'out', fn ($query) => $query->whereDoesntHave('variants', fn ($query) => $query->where('stock_quantity', '>', 0)))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'search' => $search,
            'status' => $status,
            'categoryId' => $categoryId,
            'stock' => $stock,
            'statuses' => Product::statuses(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product([
            'status' => Product::STATUS_DRAFT,
            'low_stock_threshold' => 5,
            'is_featured' => false,
        ])));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->productService->create(
            $request->validated(),
            (array) $request->file('images', []),
            $request->user(),
        );

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Product created. Add more images or adjust stock as needed.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'variants.size', 'variants.colour']);

        return view('admin.products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->productService->update(
            $product,
            $request->validated(),
            (array) $request->file('images', []),
            $request->user(),
        );

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->productService->delete($product, request()->user());

        return redirect()->route('admin.products.index')->with('success', 'Product archived and removed from the catalogue.');
    }

    private function formData(Product $product): array
    {
        $variantRows = old('variants');

        if ($variantRows === null) {
            $variantRows = $product->exists
                ? $product->variants->map(fn ($variant) => [
                    'id' => $variant->id,
                    'size_id' => $variant->size_id,
                    'colour_id' => $variant->colour_id,
                    'sku' => $variant->sku,
                    'price' => $variant->price,
                    'low_stock_threshold' => $variant->low_stock_threshold,
                    'initial_stock' => 0,
                    'is_active' => $variant->is_active,
                ])->values()->all()
                : [[
                    'id' => null,
                    'size_id' => null,
                    'colour_id' => null,
                    'sku' => '',
                    'price' => '',
                    'low_stock_threshold' => (int) $product->low_stock_threshold,
                    'initial_stock' => 0,
                    'is_active' => true,
                ]];
        }

        return [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'sizes' => Size::query()->orderBy('sort_order')->orderBy('name')->get(),
            'colours' => Colour::query()->orderBy('sort_order')->orderBy('name')->get(),
            'statuses' => Product::statuses(),
            'variantRows' => $variantRows,
        ];
    }
}
