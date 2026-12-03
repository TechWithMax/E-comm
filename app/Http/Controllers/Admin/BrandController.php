<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q'));

        $brands = Brand::query()
            ->withCount('products')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($query) => $query
                    ->where('name', 'ilike', "%{$search}%")
                    ->orWhere('slug', 'ilike', "%{$search}%"));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.brands.index', compact('brands', 'search'));
    }

    public function create(): View
    {
        return view('admin.brands.form', [
            'brand' => new Brand(['is_active' => true]),
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        }

        $brand = Brand::create($data);
        $this->auditLogger->log('brand.created', $brand, [], $brand->only(['name', 'slug', 'is_active']));

        return redirect()->route('admin.brands.index')->with('success', 'Brand created.');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $data = $request->validated();
        $oldValues = $brand->only(['name', 'slug', 'is_active']);

        if ($request->hasFile('logo')) {
            $oldLogo = $brand->logo;
            $data['logo'] = $request->file('logo')->store('brands', 'public');

            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }
        }

        $brand->update($data);
        $this->auditLogger->log('brand.updated', $brand, $oldValues, $brand->only(['name', 'slug', 'is_active']));

        return redirect()->route('admin.brands.index')->with('success', 'Brand updated.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->auditLogger->log('brand.deleted', $brand, $brand->only(['name', 'slug']), []);
        $brand->delete();

        if ($brand->logo) {
            Storage::disk('public')->delete($brand->logo);
        }

        return redirect()->route('admin.brands.index')->with('success', 'Brand deleted. Products now show no brand.');
    }
}
