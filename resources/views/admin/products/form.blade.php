@php($editing = $product->exists)

<x-admin.layout :title="$editing ? 'Edit product' : 'New product'">
    <x-admin.page-header
        eyebrow="Catalogue"
        :title="$editing ? 'Edit product' : 'New product'"
        :description="$editing ? 'Update product details, variants and imagery. Stock changes belong in Inventory so every movement remains auditable.' : 'Build a product with at least one purchasable variant. Opening stock will be logged as an inventory movement.'"
    >
        <x-slot name="actions">
            <a href="{{ route('admin.products.index') }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold hover:border-ink">Back to products</a>
            @if($editing)
                <a href="{{ route('admin.inventory.history', ['variant_id' => $product->variants->first()?->id]) }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold hover:border-ink">Stock history</a>
            @endif
        </x-slot>
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" x-data="productForm({{ Js::from($variantRows) }}, {{ (int) old('low_stock_threshold', $product->low_stock_threshold ?? 5) }})" class="grid gap-6 xl:grid-cols-3">
        @csrf
        @if($editing)
            @method('PUT')
        @endif

        <div class="space-y-6 xl:col-span-2">
            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Product details</h3>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Product name</label>
                        <input id="name" name="name" value="{{ old('name', $product->name) }}" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('name') border-rose @enderror">
                        @error('name')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="slug" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Slug</label>
                        <input id="slug" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="Generated from name" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('slug') border-rose @enderror">
                        @error('slug')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="sku" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Product SKU</label>
                        <input id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required class="w-full border-black/10 bg-white font-mono text-sm focus:border-rose focus:ring-rose @error('sku') border-rose @enderror">
                        @error('sku')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="category_id" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Category</label>
                        <select id="category_id" name="category_id" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('category_id') border-rose @enderror">
                            <option value="">Choose a category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="brand_id" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Brand</label>
                        <select id="brand_id" name="brand_id" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('brand_id') border-rose @enderror">
                            <option value="">No brand</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" @selected((int) old('brand_id', $product->brand_id) === $brand->id)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                        @error('brand_id')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="price" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Selling price (GHS)</label>
                        <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $product->price) }}" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('price') border-rose @enderror">
                        @error('price')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="compare_at_price" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Compare-at price (GHS)</label>
                        <input id="compare_at_price" name="compare_at_price" type="number" step="0.01" min="0" value="{{ old('compare_at_price', $product->compare_at_price) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                    </div>
                    <div>
                        <label for="cost_price" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Cost price (GHS)</label>
                        <input id="cost_price" name="cost_price" type="number" step="0.01" min="0" value="{{ old('cost_price', $product->cost_price) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                        <p class="mt-1 text-[10px] text-black/35">Used for stock valuation and margin reporting.</p>
                    </div>
                    <div>
                        <label for="weight_grams" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Weight (grams)</label>
                        <input id="weight_grams" name="weight_grams" type="number" min="0" value="{{ old('weight_grams', $product->weight_grams) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                    </div>
                    <div>
                        <label for="low_stock_threshold" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Default low-stock threshold</label>
                        <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="short_description" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Short description</label>
                        <textarea id="short_description" name="short_description" rows="2" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">{{ old('short_description', $product->short_description) }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="description" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Full description</label>
                        <textarea id="description" name="description" rows="7" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-black/5 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-black/5 px-6 py-5">
                    <div>
                        <h3 class="font-display text-2xl">Variants</h3>
                        <p class="mt-1 text-xs text-black/45">Each size and colour combination is a separate sellable SKU.</p>
                    </div>
                    <button type="button" class="border border-black/15 px-4 py-2 text-xs font-semibold hover:border-ink" @click="addVariant()">+ Add variant</button>
                </div>
                @error('variants')<p class="border-b border-rose/10 bg-rose/5 px-6 py-3 text-xs text-rose">{{ $message }}</p>@enderror
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-black/[0.02] text-left text-[10px] font-semibold uppercase tracking-wider text-black/40">
                            <tr>
                                <th class="px-4 py-3">Size</th>
                                <th class="px-4 py-3">Colour</th>
                                <th class="px-4 py-3">SKU</th>
                                <th class="px-4 py-3">Price override</th>
                                <th class="px-4 py-3">Low stock</th>
                                <th class="px-4 py-3">Opening stock</th>
                                <th class="px-4 py-3">Active</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5">
                            <template x-for="(variant, index) in variants" :key="variant._key">
                                <tr>
                                    <td class="px-4 py-3">
                                        <input type="hidden" :name="`variants[${index}][id]`" :value="variant.id ?? ''">
                                        <select :name="`variants[${index}][size_id]`" x-model="variant.size_id" class="min-w-28 border-black/10 bg-white text-xs focus:border-rose focus:ring-rose">
                                            <option value="">No size</option>
                                            @foreach($sizes as $size)
                                                <option value="{{ $size->id }}">{{ $size->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-3">
                                        <select :name="`variants[${index}][colour_id]`" x-model="variant.colour_id" class="min-w-28 border-black/10 bg-white text-xs focus:border-rose focus:ring-rose">
                                            <option value="">No colour</option>
                                            @foreach($colours as $colour)
                                                <option value="{{ $colour->id }}">{{ $colour->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input :name="`variants[${index}][sku]`" x-model="variant.sku" required placeholder="SKU" class="w-32 border-black/10 bg-white font-mono text-xs focus:border-rose focus:ring-rose">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input :name="`variants[${index}][price]`" x-model="variant.price" type="number" step="0.01" min="0" placeholder="Base" class="w-24 border-black/10 bg-white text-xs focus:border-rose focus:ring-rose">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input :name="`variants[${index}][low_stock_threshold]`" x-model="variant.low_stock_threshold" type="number" min="0" required class="w-20 border-black/10 bg-white text-xs focus:border-rose focus:ring-rose">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input :name="`variants[${index}][initial_stock]`" x-model="variant.initial_stock" type="number" min="0" :disabled="Boolean(variant.id)" class="w-20 border-black/10 bg-white text-xs focus:border-rose focus:ring-rose disabled:bg-stone-100 disabled:text-black/30">
                                        @if($editing)
                                            <p x-show="variant.id" class="mt-1 text-[9px] text-black/30">Use Inventory</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="checkbox" :name="`variants[${index}][is_active]`" x-model="variant.is_active" value="1" class="rounded border-black/20 text-rose focus:ring-rose">
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" class="text-xs text-black/30 hover:text-rose" @click="removeVariant(index)" :disabled="variants.length === 1">✕</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Search appearance</h3>
                <div class="mt-5 space-y-5">
                    <div>
                        <label for="meta_title" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Meta title</label>
                        <input id="meta_title" name="meta_title" value="{{ old('meta_title', $product->meta_title) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                    </div>
                    <div>
                        <label for="meta_description" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Meta description</label>
                        <textarea id="meta_description" name="meta_description" rows="3" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">{{ old('meta_description', $product->meta_description) }}</textarea>
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Publishing</h3>
                <div class="mt-5 space-y-5">
                    <div>
                        <label for="status" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Status</label>
                        <select id="status" name="status" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $product->status) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="published_at" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Publish date</label>
                        <input id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $product->published_at?->format('Y-m-d\TH:i')) }}" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                        <p class="mt-1 text-[10px] text-black/35">Leave blank to publish immediately when status is Active.</p>
                    </div>
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="mt-0.5 rounded border-black/20 text-rose focus:ring-rose">
                        <span>
                            <span class="block font-medium">Featured product</span>
                            <span class="mt-0.5 block text-xs text-black/45">Consider for homepage and campaign edits.</span>
                        </span>
                    </label>
                </div>
            </section>

            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Images</h3>
                @if($editing && $product->images->isNotEmpty())
                    <div class="mt-4 space-y-3">
                        @foreach($product->images as $image)
                            <label class="flex items-center gap-3 rounded-xl border border-black/5 p-2">
                                <img src="{{ $image->url }}" alt="" class="h-16 w-14 rounded-lg object-cover">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-xs">{{ $image->alt_text ?: $product->name }}</span>
                                    <span class="mt-1 flex items-center gap-2 text-[10px] text-black/40">
                                        <input type="radio" name="primary_image_id" value="{{ $image->id }}" @checked((int) old('primary_image_id', $product->images->firstWhere('is_primary', true)?->id) === $image->id) class="border-black/20 text-rose focus:ring-rose">
                                        Primary
                                    </span>
                                </span>
                                <span class="text-[10px] text-black/35">
                                    <input type="checkbox" name="images_to_delete[]" value="{{ $image->id }}" class="mr-1 rounded border-black/20 text-rose focus:ring-rose">Delete
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="mt-4 block w-full text-xs text-black/55 file:mr-3 file:border-0 file:bg-cream file:px-3 file:py-2 file:text-xs file:font-medium">
                <p class="mt-2 text-[10px] text-black/35">JPG, PNG or WebP · up to 4 MB each. First image is primary unless you choose another.</p>
                @error('images.*')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                @error('primary_image_id')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
            </section>

            @if($editing)
                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <h3 class="font-display text-2xl">Inventory</h3>
                    <p class="mt-2 text-xs text-black/45">Stock is managed through audited inventory movements after a variant is created.</p>
                    <a href="{{ route('admin.inventory.index', ['q' => $product->sku]) }}" class="mt-4 inline-block border border-black/15 px-4 py-2 text-xs font-semibold hover:border-ink">Open inventory</a>
                </section>
            @endif

            <button type="submit" class="w-full bg-ink px-5 py-3 text-sm font-semibold text-white hover:bg-rose">{{ $editing ? 'Save product' : 'Create product' }}</button>
        </div>
    </form>
</x-admin.layout>
