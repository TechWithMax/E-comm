<x-admin.layout title="Stock history">
    <x-admin.page-header eyebrow="Operations" title="Stock history" description="A permanent audit trail of opening stock, sales, returns and manual corrections.">
        <x-slot name="actions">
            <a href="{{ route('admin.inventory.index') }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold hover:border-ink">Back to inventory</a>
        </x-slot>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.inventory.history') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-xl border border-black/5 bg-white/70 p-4">
        @if($variantId)
            <input type="hidden" name="variant_id" value="{{ $variantId }}">
            <p class="py-2 text-xs text-black/55">Filtered to variant #{{ $variantId }}</p>
        @endif
        <div>
            <label for="type" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Movement type</label>
            <select id="type" name="type" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                <option value="">All movements</option>
                @foreach($types as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="bg-ink px-4 py-2 text-xs font-semibold text-white hover:bg-rose">Filter</button>
        <a href="{{ route('admin.inventory.history') }}" class="px-2 py-2 text-xs text-black/45 hover:text-ink">Clear</a>
    </form>

    <div class="overflow-hidden rounded-2xl border border-black/5 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-black/5 text-sm">
                <thead class="bg-black/[0.02] text-left text-[10px] font-semibold uppercase tracking-wider text-black/40">
                    <tr>
                        <th class="px-6 py-3">When</th>
                        <th class="px-4 py-3">Variant</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3">Change</th>
                        <th class="px-4 py-3">Before → after</th>
                        <th class="px-4 py-3">By</th>
                        <th class="px-6 py-3">Note</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse($movements as $movement)
                        <tr>
                            <td class="px-6 py-4 text-xs text-black/55">
                                <p>{{ $movement->created_at->format('M j, Y') }}</p>
                                <p class="mt-0.5 text-black/35">{{ $movement->created_at->format('H:i') }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="max-w-xs truncate text-sm font-medium">{{ $movement->variant->product->name }}</p>
                                <p class="mt-0.5 text-xs text-black/40">{{ $movement->variant->sku }} · {{ $movement->variant->label }}</p>
                            </td>
                            <td class="px-4 py-4 text-xs">{{ $types[$movement->type] ?? str($movement->type)->title() }}</td>
                            <td class="px-4 py-4">
                                <span class="font-mono text-sm font-semibold {{ $movement->quantity_change > 0 ? 'text-emerald-600' : 'text-rose' }}">
                                    {{ $movement->quantity_change > 0 ? '+' : '' }}{{ $movement->quantity_change }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-xs text-black/55">{{ $movement->quantity_before }} → {{ $movement->quantity_after }}</td>
                            <td class="px-4 py-4 text-xs text-black/55">{{ $movement->user?->name ?? 'System' }}</td>
                            <td class="px-6 py-4 text-xs text-black/45">
                                <span class="block max-w-sm truncate" title="{{ $movement->note }}">{{ $movement->note ?? '—' }}</span>
                                @if($movement->reference)
                                    <span class="mt-0.5 block text-[10px] text-black/30">Ref: {{ $movement->reference }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <p class="font-display text-2xl">No stock movements</p>
                                <p class="mt-2 text-sm text-black/45">Movements appear when opening stock is entered or inventory is adjusted.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($movements->hasPages())
            <div class="border-t border-black/5 px-6 py-4">{{ $movements->links() }}</div>
        @endif
    </div>
</x-admin.layout>
