@php($editing = $brand->exists)

<x-admin.layout :title="$editing ? 'Edit brand' : 'New brand'">
    <x-admin.page-header
        eyebrow="Catalogue"
        :title="$editing ? 'Edit brand' : 'New brand'"
        :description="$editing ? 'Update the label details shown alongside products.' : 'Add a designer or label to the catalogue.'"
    >
        <x-slot name="actions">
            <a href="{{ route('admin.brands.index') }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold hover:border-ink">Cancel</a>
        </x-slot>
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3">
        @csrf
        @if($editing)
            @method('PUT')
        @endif

        <div class="space-y-6 xl:col-span-2">
            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Details</h3>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Name</label>
                        <input id="name" name="name" value="{{ old('name', $brand->name) }}" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('name') border-rose @enderror">
                        @error('name')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="slug" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Slug</label>
                        <input id="slug" name="slug" value="{{ old('slug', $brand->slug) }}" placeholder="Generated from name" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('slug') border-rose @enderror">
                        @error('slug')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="website" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Website</label>
                        <input id="website" name="website" type="url" value="{{ old('website', $brand->website) }}" placeholder="https://" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('website') border-rose @enderror">
                        @error('website')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="description" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Description</label>
                        <textarea id="description" name="description" rows="5" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">{{ old('description', $brand->description) }}</textarea>
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Visibility</h3>
                <div class="mt-5 space-y-5">
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active ?? true)) class="mt-0.5 rounded border-black/20 text-rose focus:ring-rose">
                        <span>
                            <span class="block font-medium">Active</span>
                            <span class="mt-0.5 block text-xs text-black/45">Available for product assignment.</span>
                        </span>
                    </label>
                    <div>
                        <label for="sort_order" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Sort order</label>
                        <input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $brand->sort_order ?? 0) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Logo</h3>
                @if($brand->logo_url)
                    <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}" class="mt-4 h-20 w-full rounded-xl bg-cream object-contain p-3">
                @endif
                <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="mt-4 block w-full text-xs text-black/55 file:mr-3 file:border-0 file:bg-cream file:px-3 file:py-2 file:text-xs file:font-medium">
                <p class="mt-2 text-[10px] text-black/35">JPG, PNG or WebP · up to 4 MB.</p>
                @error('logo')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
            </section>

            <button type="submit" class="w-full bg-ink px-5 py-3 text-sm font-semibold text-white hover:bg-rose">{{ $editing ? 'Save changes' : 'Create brand' }}</button>
        </div>
    </form>
</x-admin.layout>
