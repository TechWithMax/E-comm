@php($editing = $category->exists)

<x-admin.layout :title="$editing ? 'Edit category' : 'New category'">
    <x-admin.page-header
        eyebrow="Catalogue"
        :title="$editing ? 'Edit category' : 'New category'"
        :description="$editing ? 'Update how this collection appears across the store.' : 'Create a collection to group products for navigation and merchandising.'"
    >
        <x-slot name="actions">
            <a href="{{ route('admin.categories.index') }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold hover:border-ink">Cancel</a>
        </x-slot>
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3">
        @csrf
        @if($editing)
            @method('PUT')
        @endif

        <div class="space-y-6 xl:col-span-2">
            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Details</h3>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Name</label>
                        <input id="name" name="name" value="{{ old('name', $category->name) }}" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('name') border-rose @enderror">
                        @error('name')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="slug" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Slug</label>
                        <input id="slug" name="slug" value="{{ old('slug', $category->slug) }}" placeholder="Generated from name" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('slug') border-rose @enderror">
                        @error('slug')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="parent_id" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Parent category</label>
                        <select id="parent_id" name="parent_id" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('parent_id') border-rose @enderror">
                            <option value="">No parent</option>
                            @foreach($parents as $parent)
                                <option value="{{ $parent->id }}" @selected((int) old('parent_id', $category->parent_id) === $parent->id)>{{ $parent->name }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="description" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Description</label>
                        <textarea id="description" name="description" rows="4" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('description') border-rose @enderror">{{ old('description', $category->description) }}</textarea>
                        @error('description')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Search appearance</h3>
                <div class="mt-5 space-y-5">
                    <div>
                        <label for="meta_title" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Meta title</label>
                        <input id="meta_title" name="meta_title" value="{{ old('meta_title', $category->meta_title) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                    </div>
                    <div>
                        <label for="meta_description" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Meta description</label>
                        <textarea id="meta_description" name="meta_description" rows="3" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">{{ old('meta_description', $category->meta_description) }}</textarea>
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Visibility</h3>
                <div class="mt-5 space-y-5">
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true)) class="mt-0.5 rounded border-black/20 text-rose focus:ring-rose">
                        <span>
                            <span class="block font-medium">Active</span>
                            <span class="mt-0.5 block text-xs text-black/45">Visible in storefront navigation and filters.</span>
                        </span>
                    </label>
                    <div>
                        <label for="sort_order" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Sort order</label>
                        <input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Image</h3>
                @if($category->image_url)
                    <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="mt-4 aspect-[4/3] w-full rounded-xl object-cover">
                @endif
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="mt-4 block w-full text-xs text-black/55 file:mr-3 file:border-0 file:bg-cream file:px-3 file:py-2 file:text-xs file:font-medium">
                <p class="mt-2 text-[10px] text-black/35">JPG, PNG or WebP · up to 4 MB.</p>
                @error('image')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
            </section>

            <button type="submit" class="w-full bg-ink px-5 py-3 text-sm font-semibold text-white hover:bg-rose">{{ $editing ? 'Save changes' : 'Create category' }}</button>
        </div>
    </form>
</x-admin.layout>
