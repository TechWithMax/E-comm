<x-admin.layout title="Edit size">
    <x-admin.page-header eyebrow="Catalogue" title="Edit size" :description="$size->name.">
        <x-slot name="actions">
            <a href="{{ route('admin.sizes.index') }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold hover:border-ink">Cancel</a>
        </x-slot>
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.sizes.update', $size) }}" class="max-w-xl rounded-2xl border border-black/5 bg-white p-6">
        @csrf
        @method('PUT')
        <div class="space-y-5">
            <div>
                <label for="name" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Name</label>
                <input id="name" name="name" value="{{ old('name', $size->name) }}" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
            </div>
            <div>
                <label for="code" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Code</label>
                <input id="code" name="code" value="{{ old('code', $size->code) }}" required class="w-full border-black/10 bg-white text-sm uppercase focus:border-rose focus:ring-rose">
            </div>
            <div>
                <label for="sort_order" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Sort order</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $size->sort_order) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
            </div>
            <button type="submit" class="bg-ink px-5 py-2.5 text-xs font-semibold text-white hover:bg-rose">Save size</button>
        </div>
    </form>
</x-admin.layout>
