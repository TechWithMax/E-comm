<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q'));

        $categories = Category::query()
            ->with('parent')
            ->withCount(['products', 'children'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($query) => $query
                    ->where('name', 'ilike', "%{$search}%")
                    ->orWhere('slug', 'ilike', "%{$search}%"));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
            'allCategories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        $parents = Category::query()->orderBy('name')->get();

        return view('admin.categories.form', [
            'category' => new Category(['is_active' => true]),
            'parents' => $parents,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->assertParentIsValid($request);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $category = Category::create($data);
        $this->auditLogger->log('category.created', $category, [], $category->only(['name', 'slug', 'is_active']));

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        $parents = Category::query()
            ->whereKeyNot($category->id)
            ->orderBy('name')
            ->get();

        return view('admin.categories.form', compact('category', 'parents'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $this->assertParentIsValid($request, $category);
        $oldValues = $category->only(['name', 'slug', 'parent_id', 'is_active']);

        if ($request->hasFile('image')) {
            $oldImage = $category->image;
            $data['image'] = $request->file('image')->store('categories', 'public');

            if ($oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        }

        $category->update($data);
        $this->auditLogger->log('category.updated', $category, $oldValues, $category->only([
            'name', 'slug', 'parent_id', 'is_active',
        ]));

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            return back()->with('error', 'Move or delete the subcategories before deleting this category.');
        }

        $validated = $request->validate([
            'reassign_to' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        if ($category->products()->exists()) {
            if (empty($validated['reassign_to'])) {
                throw ValidationException::withMessages([
                    'reassign_to' => 'Choose a category to move existing products to before deleting this one.',
                ]);
            }

            if ((int) $validated['reassign_to'] === $category->id) {
                throw ValidationException::withMessages([
                    'reassign_to' => 'Products cannot be reassigned to the category being deleted.',
                ]);
            }
        }

        DB::transaction(function () use ($category, $validated) {
            if (! empty($validated['reassign_to'])) {
                $category->products()->update(['category_id' => $validated['reassign_to']]);
            }

            $this->auditLogger->log('category.deleted', $category, $category->only(['name', 'slug']), []);
            $category->delete();
        });

        if ($category->image) {
            Storage::disk('public')->delete($category->image);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    private function assertParentIsValid(Request $request, ?Category $category = null): void
    {
        if (! $request->filled('parent_id') || ! $category) {
            return;
        }

        $parent = Category::find($request->integer('parent_id'));

        if ($parent && $parent->isDescendantOf($category)) {
            throw ValidationException::withMessages([
                'parent_id' => 'A category cannot be moved beneath itself or one of its subcategories.',
            ]);
        }
    }
}
