<x-admin.layout title="Edit colour">
    <x-admin.page-header eyebrow="Catalogue" title="Edit colour" :description="$colour->name.">
        <x-slot name="actions">
            <a href="{{ route('admin.colours.index') }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold hover:border-ink">Cancel</a>
        </x-slot>
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.colours.update', $colour) }}" class="max-w-xl rounded-2xl border border-black/5 bg-white p-6">
        @csrf
        @method('PUT')
        <div class="space-y-5">
            <div>
                <label for="name" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Name</label>
                <input id="name" name="name" value="{{ old('name', $colour->name) }}" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
            </div>
            <div>
                <label for="slug" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $colour->slug) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
            </div>
            <div>
                <label for="hex_code" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Hex code</label>
                <div class="flex items-center gap-3">
                    <span class="h-10 w-10 rounded-full border border-black/10" style="background-color: {{ $colour->hex_code ?: '#F3F0E9' }}"></span>
                    <input id="hex_code" name="hex_code" value="{{ old('hex_code', $colour->hex_code) }}" placeholder="#B08D62" class="w-full border-black/10 bg-white font-mono text-sm focus:border-rose focus:ring-rose">
                </div>
            </div>
            <div>
                <label for="sort_order" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Sort order</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $colour->sort_order) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
            </div>
            <button type="submit" class="bg-ink px-5 py-2.5 text-xs font-semibold text-white hover:bg-rose">Save colour</button>
        </div>
    </form>
</x-admin.layout>
