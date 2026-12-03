<x-admin.layout title="Dashboard">
    <x-admin.page-header
        eyebrow="Store overview"
        title="Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ str(auth()->user()->name)->before(' ') }}."
        description="Catalogue and inventory health at a glance. Orders and revenue arrive in the next phase."
    >
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('products.manage'))
                <a href="{{ route('admin.products.create') }}" class="bg-ink px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-rose">Add product</a>
            @endif
            @if(auth()->user()->hasPermission('inventory.view'))
                <a href="{{ route('admin.inventory.index') }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold transition hover:border-ink">Review inventory</a>
            @endif
        </x-slot>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.dashboard') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-black/5 bg-white/70 p-4">
        <div>
            <label for="date_from" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">From</label>
            <input id="date_from" name="date_from" type="date" value="{{ $from->format('Y-m-d') }}" class="border-black/10 bg-white text-xs focus:border-rose focus:ring-rose">
        </div>
        <div>
            <label for="date_to" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">To</label>
            <input id="date_to" name="date_to" type="date" value="{{ $to->format('Y-m-d') }}" class="border-black/10 bg-white text-xs focus:border-rose focus:ring-rose">
        </div>
        <button type="submit" class="bg-ink px-4 py-2 text-xs font-semibold text-white hover:bg-rose">Apply range</button>
        <a href="{{ route('admin.dashboard') }}" class="px-2 py-2 text-xs text-black/45 hover:text-ink">Reset</a>
        <p class="ml-auto text-[10px] uppercase tracking-wider text-black/35">Reporting {{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }}</p>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-black/5 bg-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Catalogue</p>
                <span class="text-lg text-black/20">◇</span>
            </div>
            <p class="mt-4 font-display text-4xl">{{ number_format($stats['products']) }}</p>
            <p class="mt-2 text-xs text-black/45">{{ number_format($stats['active_products']) }} active · {{ number_format($stats['new_products']) }} new in range</p>
        </div>
        <div class="rounded-2xl border border-black/5 bg-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Stock on hand</p>
                <span class="text-lg text-black/20">▦</span>
            </div>
            <p class="mt-4 font-display text-4xl">{{ number_format($stats['stock_units']) }}</p>
            <p class="mt-2 text-xs text-black/45">{{ number_format($stats['variants']) }} active variants</p>
        </div>
        <div class="rounded-2xl border border-black/5 bg-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Stock alerts</p>
                <span class="text-lg text-black/20">!</span>
            </div>
            <p class="mt-4 font-display text-4xl {{ $stats['low_stock'] + $stats['out_of_stock'] > 0 ? 'text-rose' : '' }}">{{ number_format($stats['low_stock'] + $stats['out_of_stock']) }}</p>
            <p class="mt-2 text-xs text-black/45">{{ number_format($stats['low_stock']) }} low · {{ number_format($stats['out_of_stock']) }} out of stock</p>
        </div>
        <div class="rounded-2xl border border-black/5 bg-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Stock value at cost</p>
                <span class="text-lg text-black/20">₵</span>
            </div>
            <p class="mt-4 font-display text-3xl">GHS {{ number_format($stats['inventory_value'], 2) }}</p>
            <p class="mt-2 text-xs text-black/45">Falls back to selling price where cost is blank</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="rounded-2xl border border-black/5 bg-white p-6 xl:col-span-2">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Inventory activity</p>
                    <h3 class="mt-2 font-display text-2xl">Stock movement</h3>
                </div>
                <a href="{{ route('admin.inventory.history') }}" class="text-xs text-black/45 hover:text-rose">Full history →</a>
            </div>
            <div class="mt-6 h-64">
                <canvas data-admin-line-chart="{{ base64_encode(json_encode($movementChart->values())) }}"></canvas>
            </div>
        </section>

        <section class="rounded-2xl border border-black/5 bg-ink p-6 text-white">
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-white/40">Quick actions</p>
            <h3 class="mt-2 font-display text-2xl">Keep the store moving</h3>
            <div class="mt-6 space-y-2 text-sm">
                @if(auth()->user()->hasPermission('products.manage'))
                    <a href="{{ route('admin.products.create') }}" class="flex items-center justify-between rounded-lg bg-white/5 px-4 py-3 hover:bg-white/10"><span>Create a product</span><span>→</span></a>
                @endif
                @if(auth()->user()->hasPermission('categories.manage'))
                    <a href="{{ route('admin.categories.create') }}" class="flex items-center justify-between rounded-lg bg-white/5 px-4 py-3 hover:bg-white/10"><span>Add a category</span><span>→</span></a>
                @endif
                @if(auth()->user()->hasPermission('inventory.view'))
                    <a href="{{ route('admin.inventory.index', ['stock' => 'low']) }}" class="flex items-center justify-between rounded-lg bg-white/5 px-4 py-3 hover:bg-white/10"><span>Replenish low stock</span><span>→</span></a>
                @endif
                @if(auth()->user()->hasPermission('users.manage'))
                    <a href="{{ route('admin.users.create') }}" class="flex items-center justify-between rounded-lg bg-white/5 px-4 py-3 hover:bg-white/10"><span>Invite a team member</span><span>→</span></a>
                @endif
            </div>
            <div class="mt-8 border-t border-white/10 pt-5 text-xs text-white/45">
                {{ number_format($stats['staff']) }} team {{ Str::plural('member', $stats['staff']) }} with access
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-black/5 bg-white">
            <div class="flex items-center justify-between border-b border-black/5 px-6 py-5">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Needs attention</p>
                    <h3 class="mt-1 font-display text-2xl">Low stock</h3>
                </div>
                <a href="{{ route('admin.inventory.index', ['stock' => 'low']) }}" class="text-xs text-black/45 hover:text-rose">View all →</a>
            </div>
            @if($lowStockVariants->isEmpty())
                <div class="px-6 py-12 text-center text-sm text-black/45">Every active variant is above its low-stock threshold.</div>
            @else
                <div class="divide-y divide-black/5">
                    @foreach($lowStockVariants as $variant)
                        <div class="flex items-center justify-between gap-4 px-6 py-4">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">{{ $variant->product->name }}</p>
                                <p class="mt-1 text-xs text-black/45">{{ $variant->label }} · {{ $variant->sku }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-display text-2xl text-rose">{{ $variant->stock_quantity }}</p>
                                <p class="text-[10px] uppercase tracking-wider text-black/35">left</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-black/5 bg-white">
            <div class="flex items-center justify-between border-b border-black/5 px-6 py-5">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Latest</p>
                    <h3 class="mt-1 font-display text-2xl">Stock movements</h3>
                </div>
                <a href="{{ route('admin.inventory.history') }}" class="text-xs text-black/45 hover:text-rose">View all →</a>
            </div>
            @if($recentMovements->isEmpty())
                <div class="px-6 py-12 text-center text-sm text-black/45">Stock adjustments will appear here.</div>
            @else
                <div class="divide-y divide-black/5">
                    @foreach($recentMovements as $movement)
                        <div class="flex items-center justify-between gap-4 px-6 py-4">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">{{ $movement->variant->product->name }}</p>
                                <p class="mt-1 text-xs text-black/45">{{ $movement->variant->sku }} · {{ str($movement->type)->replace('_', ' ')->title() }} · {{ $movement->created_at->diffForHumans() }}</p>
                            </div>
                            <span class="font-mono text-sm font-semibold {{ $movement->quantity_change > 0 ? 'text-emerald-600' : 'text-rose' }}">
                                {{ $movement->quantity_change > 0 ? '+' : '' }}{{ $movement->quantity_change }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="mt-6 rounded-2xl border border-black/5 bg-white">
        <div class="border-b border-black/5 px-6 py-5">
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-black/40">Audit trail</p>
            <h3 class="mt-1 font-display text-2xl">Recent activity</h3>
        </div>
        @if($recentActivity->isEmpty())
            <div class="px-6 py-10 text-center text-sm text-black/45">Administrative actions will be recorded here.</div>
        @else
            <div class="divide-y divide-black/5">
                @foreach($recentActivity as $activity)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 text-xs">
                        <div class="flex items-center gap-3">
                            <span class="h-1.5 w-1.5 rounded-full bg-rose"></span>
                            <span class="font-medium">{{ str($activity->action)->after('.')->replace('.', ' ')->headline() }}</span>
                            <span class="text-black/35">{{ $activity->user?->name ?? 'System' }}</span>
                        </div>
                        <span class="text-black/35">{{ $activity->created_at?->diffForHumans() }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-admin.layout>
