<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('products.manage');
    }

    protected function prepareForValidation(): void
    {
        $variants = collect($this->input('variants', []))
            ->filter(fn ($variant) => is_array($variant) && filled($variant['sku'] ?? null))
            ->map(function ($variant) {
                foreach (['size_id', 'colour_id', 'price', 'low_stock_threshold', 'initial_stock'] as $field) {
                    if (($variant[$field] ?? '') === '') {
                        $variant[$field] = null;
                    }
                }

                $variant['is_active'] = filter_var($variant['is_active'] ?? true, FILTER_VALIDATE_BOOL);

                return $variant;
            })
            ->values()
            ->all();

        $this->merge([
            'variants' => $variants,
            'is_featured' => $this->boolean('is_featured'),
            'images_to_delete' => array_filter((array) $this->input('images_to_delete', [])),
        ]);
    }

    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        $variantRules = [
            'variants' => [$product ? 'required' : 'required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer', 'distinct'],
            'variants.*.size_id' => ['nullable', 'integer', 'exists:sizes,id'],
            'variants.*.colour_id' => ['nullable', 'integer', 'exists:colours,id'],
            'variants.*.sku' => ['required', 'string', 'max:100', 'distinct'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'variants.*.low_stock_threshold' => ['required', 'integer', 'min:0', 'max:65535'],
            'variants.*.initial_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.is_active' => ['boolean'],
        ];

        foreach ((array) $this->input('variants', []) as $index => $variant) {
            $variantRules["variants.{$index}.sku"][] = Rule::unique('product_variants', 'sku')
                ->ignore($variant['id'] ?? null);
        }

        return [
            ...$variantRules,
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:220',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($product),
            ],
            'sku' => [
                'required',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->ignore($product),
            ],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:20000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'status' => ['required', Rule::in(array_keys(Product::statuses()))],
            'is_featured' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:65535'],
            'weight_grams' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'images_to_delete' => ['nullable', 'array'],
            'images_to_delete.*' => ['integer', 'distinct'],
            'primary_image_id' => ['nullable', 'integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'variants.required' => 'Add at least one size or product variant.',
            'variants.min' => 'Add at least one size or product variant.',
            'variants.*.sku.distinct' => 'Each variant must have its own SKU.',
        ];
    }
}
