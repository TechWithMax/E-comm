<x-admin.layout title="Inventory">
    <x-admin.page-header eyebrow="Operations" title="Inventory" description="Every adjustment is recorded against a variant with a before-and-after stock count.">
        <x-slot name="actions">
            <a href="{{ route('admin.inventory.history') }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold hover:border-ink">Stock history</a>
        </x-slot>
    </x-admin.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-black/5 bg-white p-5">
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Active variants</p>
            <p class="mt-3 font-display text-3xl">{{ number_format($stats['total']) }}</p>
        </div>
        <div class="rounded-2xl border border-black/5 bg-white p-5">
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Units on hand</p>
            <p class="mt-3 font-display text-3xl">{{ number_format($stats['units']) }}</p>
        </div>
        <div class="rounded-2xl border border-black/5 bg-white p-5">
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Low stock</p>
            <p class="mt-3 font-display text-3xl text-amber-600">{{ number_format($stats['low']) }}</p>
        </div>
        <div class="rounded-2xl border border-black/5 bg-white p-5">
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Out of stock</p>
            <p class="mt-3 font-display text-3xl text-rose">{{ number_format($stats['out']) }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.inventory.index') }}" class="mb-5 rounded-xl border border-black/5 bg-white/70 p-4">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search variant SKU or product" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose xl:col-span-2">
            <select name="product_id" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                <option value="">All products</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}" @selected($productId === $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
            <select name="stock" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                <option value="">Any stock level</option>
                <option value="low" @selected($stock === 'low')>Low stock</option>
                <option value="out" @selected($stock === 'out')>Out of stock</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-ink px-4 py-2 text-xs font-semibold text-white hover:bg-rose">Filter</button>
                <a href="{{ route('admin.inventory.index') }}" class="border border-black/10 px-3 py-2 text-xs text-black/45 hover:text-ink">Clear</a>
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-black/5 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-black/5 text-sm">
                <thead class="bg-black/[0.02] text-left text-[10px] font-semibold uppercase tracking-wider text-black/40">
                    <tr>
                        <th class="px-6 py-3">Variant</th>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Price</th>
                        <th class="px-4 py-3">On hand</th>
                        <th class="px-4 py-3">Threshold</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse($variants as $variant)
                        <tr class="align-middle" x-data="{ adjusting: false, delta: '' }">
                            <td class="px-6 py-4">
                                <p class="font-mono text-xs font-medium">{{ $variant->sku }}</p>
                                <p class="mt-1 text-xs text-black/40">{{ $variant->label }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="max-w-xs truncate text-sm">{{ $variant->product->name }}</p>
                                <p class="mt-0.5 text-xs text-black/40">{{ $variant->product->category->name }}</p>
                            </td>
                            <td class="px-4 py-4 text-xs">GHS {{ number_format((float) ($variant->price ?? $variant->product->price), 2) }}</td>
                            <td class="px-4 py-4">
                                <p class="font-display text-2xl {{ $variant->stock_quantity <= 0 ? 'text-rose' : ($variant->isLowStock() ? 'text-amber-600' : '') }}">{{ number_format($variant->stock_quantity) }}</p>
                            </td>
                            <td class="px-4 py-4 text-xs text-black/45">{{ $variant->low_stock_threshold }}</td>
                            <td class="px-4 py-4"><x-admin.status-badge :status="$variant->stock_status" /></td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3 text-xs">
                                    <a href="{{ route('admin.inventory.history', ['variant_id' => $variant->id]) }}" class="text-black/45 hover:text-rose">History</a>
                                    @if(auth()->user()->hasPermission('inventory.manage'))
                                        <button type="button" class="font-medium hover:text-rose" @click="adjusting = true">Adjust</button>
                                    @endif
                                </div>

                                <div x-show="adjusting" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4 text-left" @click.self="adjusting = false" @keydown.escape.window="adjusting = false">
                                    <div class="w-full max-w-lg rounded-2xl bg-white p-6 text-left shadow-2xl">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.25em] text-rose">Stock adjustment</p>
                                        <h3 class="mt-2 font-display text-2xl">{{ $variant->product->name }}</h3>
                                        <p class="mt-1 text-xs text-black/45">{{ $variant->sku }} · {{ $variant->label }} · currently {{ $variant->stock_quantity }} on hand</p>

                                        <form method="POST" action="{{ route('admin.inventory.adjust', $variant) }}" class="mt-5 space-y-4">
                                            @csrf
                                            <div>
                                                <label for="quantity-{{ $variant->id }}" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Quantity change</label>
                                                <div class="flex gap-2">
                                                    <button type="button" class="border border-black/10 px-3 text-xs" @click="delta = delta === '' ? 1 : Math.abs(Number(delta))">+</button>
                                                    <button type="button" class="border border-black/10 px-3 text-xs" @click="delta = delta === '' ? -1 : -Math.abs(Number(delta))">−</button>
                                                    <input id="quantity-{{ $variant->id }}" name="quantity_change" type="number" step="1" required x-model="delta" placeholder="e.g. 10 or -2" class="flex-1 border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                                                </div>
                                                <p class="mt-1 text-[10px] text-black/35">Use a negative number to reduce stock. Stock can never fall below zero.</p>
                                            </div>
                                            <div>
                                                <label for="type-{{ $variant->id }}" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Reason</label>
                                                <select id="type-{{ $variant->id }}" name="type" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                                                    @foreach(\App\Models\InventoryMovement::adjustmentTypes() as $value => $label)
                                                        <option value="{{ $value }}">{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <label for="reference-{{ $variant->id }}" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Reference</label>
                                                    <input id="reference-{{ $variant->id }}" name="reference" placeholder="PO or return no." class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                                                </div>
                                                <div>
                                                    <label for="note-{{ $variant->id }}" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Note</label>
                                                    <input id="note-{{ $variant->id }}" name="note" required placeholder="Reason for change" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                                                </div>
                                            </div>
                                            <div class="flex justify-end gap-3 pt-2">
                                                <button type="button" class="border border-black/15 px-4 py-2 text-xs" @click="adjusting = false">Cancel</button>
                                                <button type="submit" class="bg-ink px-4 py-2 text-xs font-semibold text-white hover:bg-rose">Record adjustment</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <p class="font-display text-2xl">No variants found</p>
                                <p class="mt-2 text-sm text-black/45">Adjust the filters or add a product with variants.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($variants->hasPages())
            <div class="border-t border-black/5 px-6 py-4">{{ $variants->links() }}</div>
        @endif
    </div>
</x-admin.layout>
