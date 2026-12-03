<x-admin.layout title="Products">
    <x-admin.page-header eyebrow="Catalogue" title="Products" description="Create products, manage variants and keep pricing and merchandising current.">
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('products.manage'))
                <a href="{{ route('admin.products.create') }}" class="bg-ink px-5 py-2.5 text-xs font-semibold text-white hover:bg-rose">New product</a>
            @endif
        </x-slot>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.products.index') }}" class="mb-5 rounded-xl border border-black/5 bg-white/70 p-4">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-6">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search name or SKU" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose xl:col-span-2">
            <select name="status" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                <option value="">All statuses</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="category_id" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                <option value="">All categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="stock" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                <option value="">Any stock level</option>
                <option value="low" @selected($stock === 'low')>Low stock</option>
                <option value="out" @selected($stock === 'out')>Out of stock</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-ink px-4 py-2 text-xs font-semibold text-white hover:bg-rose">Filter</button>
                <a href="{{ route('admin.products.index') }}" class="border border-black/10 px-3 py-2 text-xs text-black/45 hover:text-ink">Clear</a>
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-black/5 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-black/5 text-sm">
                <thead class="bg-black/[0.02] text-left text-[10px] font-semibold uppercase tracking-wider text-black/40">
                    <tr>
                        <th class="px-6 py-3">Product</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Price</th>
                        <th class="px-4 py-3">Variants</th>
                        <th class="px-4 py-3">Stock</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse($products as $product)
                        <tr class="align-middle">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if($product->primaryImage)
                                        <img src="{{ $product->primaryImage->url }}" alt="" class="h-12 w-10 rounded-lg object-cover">
                                    @else
                                        <div class="flex h-12 w-10 items-center justify-center rounded-lg bg-cream text-xs">{{ str($product->name)->substr(0, 1)->upper() }}</div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">{{ $product->name }}</p>
                                        <p class="mt-0.5 text-xs text-black/35">{{ $product->sku }}@if($product->brand) · {{ $product->brand->name }}@endif</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs text-black/55">{{ $product->category->name }}</td>
                            <td class="px-4 py-4 text-xs font-medium">GHS {{ number_format((float) $product->price, 2) }}</td>
                            <td class="px-4 py-4 text-xs">{{ $product->variants->count() }}</td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-medium">{{ number_format($product->total_stock) }}</span>
                                    <x-admin.status-badge :status="$product->stock_status" />
                                </div>
                            </td>
                            <td class="px-4 py-4"><x-admin.status-badge :status="$product->status" /></td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3 text-xs">
                                    @if(auth()->user()->hasPermission('products.manage'))
                                        <a href="{{ route('admin.products.edit', $product) }}" class="font-medium hover:text-rose">Edit</a>
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Archive and remove this product from the catalogue?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-black/35 hover:text-rose">Delete</button>
                                        </form>
                                    @else
                                        <span class="text-black/30">View only</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <p class="font-display text-2xl">No products found</p>
                                <p class="mt-2 text-sm text-black/45">Adjust the filters or add your first product.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
            <div class="border-t border-black/5 px-6 py-4">{{ $products->links() }}</div>
        @endif
    </div>
</x-admin.layout>
