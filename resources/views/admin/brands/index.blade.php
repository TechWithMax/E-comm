<x-admin.layout title="Brands">
    <x-admin.page-header eyebrow="Catalogue" title="Brands" description="Manage the labels and designers represented in the store. Deleting a brand keeps its products and clears the brand reference.">
        <x-slot name="actions">
            <a href="{{ route('admin.brands.create') }}" class="bg-ink px-5 py-2.5 text-xs font-semibold text-white hover:bg-rose">New brand</a>
        </x-slot>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.brands.index') }}" class="mb-5 flex flex-wrap gap-3">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search brands" class="w-full max-w-sm border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
        <button type="submit" class="border border-black/15 bg-white px-4 py-2 text-xs font-semibold hover:border-ink">Search</button>
        @if($search !== '')
            <a href="{{ route('admin.brands.index') }}" class="px-2 py-2 text-xs text-black/45 hover:text-ink">Clear</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl border border-black/5 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-black/5 text-sm">
                <thead class="bg-black/[0.02] text-left text-[10px] font-semibold uppercase tracking-wider text-black/40">
                    <tr>
                        <th class="px-6 py-3">Brand</th>
                        <th class="px-4 py-3">Products</th>
                        <th class="px-4 py-3">Website</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse($brands as $brand)
                        <tr x-data="{ confirming: false }">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if($brand->logo_url)
                                        <img src="{{ $brand->logo_url }}" alt="" class="h-10 w-10 rounded-lg bg-cream object-contain p-1">
                                    @else
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-cream text-xs">{{ str($brand->name)->substr(0, 1)->upper() }}</div>
                                    @endif
                                    <div>
                                        <p class="font-medium">{{ $brand->name }}</p>
                                        <p class="mt-0.5 text-xs text-black/35">/{{ $brand->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs">{{ number_format($brand->products_count) }}</td>
                            <td class="px-4 py-4 text-xs text-black/55">
                                @if($brand->website)
                                    <a href="{{ $brand->website }}" target="_blank" rel="noopener noreferrer" class="hover:text-rose">Visit ↗</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider {{ $brand->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-stone-200 bg-stone-100 text-stone-600' }}">
                                    {{ $brand->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-xs text-black/45">{{ $brand->sort_order }}</td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3 text-xs">
                                    <a href="{{ route('admin.brands.edit', $brand) }}" class="font-medium hover:text-rose">Edit</a>
                                    <button type="button" class="text-black/35 hover:text-rose" @click="confirming = true">Delete</button>
                                </div>

                                <div x-show="confirming" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4 text-left" @click.self="confirming = false" @keydown.escape.window="confirming = false">
                                    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.25em] text-rose">Delete brand</p>
                                        <h3 class="mt-2 font-display text-2xl">{{ $brand->name }}</h3>
                                        <p class="mt-3 text-sm text-black/55">Products linked to this brand will remain in the catalogue and show no brand.</p>
                                        <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="mt-6 flex justify-end gap-3">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="border border-black/15 px-4 py-2 text-xs" @click="confirming = false">Cancel</button>
                                            <button type="submit" class="bg-rose px-4 py-2 text-xs font-semibold text-white hover:bg-ink">Delete brand</button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center text-sm text-black/45">No brands found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($brands->hasPages())
            <div class="border-t border-black/5 px-6 py-4">{{ $brands->links() }}</div>
        @endif
    </div>
</x-admin.layout>
