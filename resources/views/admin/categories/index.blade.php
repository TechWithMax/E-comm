<x-admin.layout title="Categories">
    <x-admin.page-header eyebrow="Catalogue" title="Categories" description="Organise the catalogue into clear, shoppable collections. Deleting a category with products requires moving those products first.">
        <x-slot name="actions">
            <a href="{{ route('admin.categories.create') }}" class="bg-ink px-5 py-2.5 text-xs font-semibold text-white hover:bg-rose">New category</a>
        </x-slot>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.categories.index') }}" class="mb-5 flex flex-wrap gap-3">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search categories" class="w-full max-w-sm border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
        <button type="submit" class="border border-black/15 bg-white px-4 py-2 text-xs font-semibold hover:border-ink">Search</button>
        @if($search !== '')
            <a href="{{ route('admin.categories.index') }}" class="px-2 py-2 text-xs text-black/45 hover:text-ink">Clear</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl border border-black/5 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-black/5 text-sm">
                <thead class="bg-black/[0.02] text-left text-[10px] font-semibold uppercase tracking-wider text-black/40">
                    <tr>
                        <th class="px-6 py-3">Category</th>
                        <th class="px-4 py-3">Parent</th>
                        <th class="px-4 py-3">Products</th>
                        <th class="px-4 py-3">Subcategories</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse($categories as $category)
                        <tr class="align-middle" x-data="{ confirming: false }">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if($category->image)
                                        <img src="{{ $category->image_url }}" alt="" class="h-10 w-10 rounded-lg object-cover">
                                    @else
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-cream text-xs">{{ str($category->name)->substr(0, 1)->upper() }}</div>
                                    @endif
                                    <div>
                                        <p class="font-medium">{{ $category->name }}</p>
                                        <p class="mt-0.5 text-xs text-black/35">/{{ $category->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs text-black/55">{{ $category->parent?->name ?? '—' }}</td>
                            <td class="px-4 py-4 text-xs">{{ number_format($category->products_count) }}</td>
                            <td class="px-4 py-4 text-xs">{{ number_format($category->children_count) }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider {{ $category->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-stone-200 bg-stone-100 text-stone-600' }}">
                                    {{ $category->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-xs text-black/45">{{ $category->sort_order }}</td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3 text-xs">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="font-medium hover:text-rose">Edit</a>
                                    <button type="button" class="text-black/35 hover:text-rose" @click="confirming = true">Delete</button>
                                </div>

                                <div x-show="confirming" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4 text-left" @keydown.escape.window="confirming = false">
                                    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" @click.outside="confirming = false">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.25em] text-rose">Delete category</p>
                                        <h3 class="mt-2 font-display text-2xl">{{ $category->name }}</h3>
                                        @if($category->children_count > 0)
                                            <p class="mt-3 text-sm text-black/55">This category has subcategories. Move or delete those first.</p>
                                            <div class="mt-6 flex justify-end">
                                                <button type="button" class="border border-black/15 px-4 py-2 text-xs" @click="confirming = false">Close</button>
                                            </div>
                                        @else
                                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="mt-4">
                                                @csrf
                                                @method('DELETE')
                                                @if($category->products_count > 0)
                                                    <p class="text-sm text-black/55">This category contains {{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}. Move them to another category before deleting.</p>
                                                    <label for="reassign-{{ $category->id }}" class="mt-4 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Move products to</label>
                                                    <select id="reassign-{{ $category->id }}" name="reassign_to" required class="mt-1 w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                                                        <option value="">Choose a category</option>
                                                        @foreach($allCategories->where('id', '!=', $category->id) as $destination)
                                                            <option value="{{ $destination->id }}">{{ $destination->name }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <p class="text-sm text-black/55">This category is empty and can be deleted safely.</p>
                                                @endif
                                                <div class="mt-6 flex justify-end gap-3">
                                                    <button type="button" class="border border-black/15 px-4 py-2 text-xs" @click="confirming = false">Cancel</button>
                                                    <button type="submit" class="bg-rose px-4 py-2 text-xs font-semibold text-white hover:bg-ink">Delete category</button>
                                                </div>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center text-sm text-black/45">No categories found. Create your first collection to begin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($categories->hasPages())
            <div class="border-t border-black/5 px-6 py-4">{{ $categories->links() }}</div>
        @endif
    </div>
</x-admin.layout>
