<x-admin.layout title="Sizes & colours">
    <x-admin.page-header eyebrow="Catalogue" title="Sizes & colours" description="Reference values used to build product variants. A size or colour in use cannot be deleted." />

    <div class="mb-6 flex gap-2 border-b border-black/10">
        <a href="{{ route('admin.sizes.index') }}" class="-mb-px border-b-2 border-ink px-4 py-3 text-xs font-semibold uppercase tracking-wider">Sizes</a>
        <a href="{{ route('admin.colours.index') }}" class="-mb-px border-b-2 border-transparent px-4 py-3 text-xs font-semibold uppercase tracking-wider text-black/40 hover:text-ink">Colours</a>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="rounded-2xl border border-black/5 bg-white p-6">
            <h3 class="font-display text-2xl">Add a size</h3>
            <form method="POST" action="{{ route('admin.sizes.store') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="name" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required placeholder="e.g. Medium" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                </div>
                <div>
                    <label for="code" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Code</label>
                    <input id="code" name="code" value="{{ old('code') }}" required placeholder="e.g. M" class="w-full border-black/10 bg-white text-sm uppercase focus:border-rose focus:ring-rose">
                </div>
                <div>
                    <label for="sort_order" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Sort order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', 0) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                </div>
                <button type="submit" class="w-full bg-ink px-4 py-2.5 text-xs font-semibold text-white hover:bg-rose">Add size</button>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-black/5 bg-white xl:col-span-2">
            <div class="border-b border-black/5 px-6 py-4">
                <h3 class="font-display text-2xl">Size list</h3>
                <p class="mt-1 text-xs text-black/45">{{ $sizes->count() }} defined</p>
            </div>
            <div class="divide-y divide-black/5">
                @forelse($sizes as $size)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                        <div class="flex items-center gap-4">
                            <div class="flex h-10 w-12 items-center justify-center rounded-lg bg-cream font-mono text-xs font-semibold">{{ $size->code }}</div>
                            <div>
                                <p class="text-sm font-medium">{{ $size->name }}</p>
                                <p class="mt-0.5 text-xs text-black/40">{{ $size->variants_count }} {{ Str::plural('variant', $size->variants_count) }} · order {{ $size->sort_order }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 text-xs">
                            <a href="{{ route('admin.sizes.edit', $size) }}" class="font-medium hover:text-rose">Edit</a>
                            <form method="POST" action="{{ route('admin.sizes.destroy', $size) }}" onsubmit="return confirm('Delete this size?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-black/35 hover:text-rose">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-12 text-center text-sm text-black/45">No sizes yet. The seeder normally provides standard sizes.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-admin.layout>
