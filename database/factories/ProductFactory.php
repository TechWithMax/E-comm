<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name' => str(fake()->unique()->words(3, true))->title()->toString(),
            'sku' => fake()->unique()->bothify('PRD-####-????'),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraphs(2, true),
            'price' => fake()->randomFloat(2, 80, 900),
            'compare_at_price' => null,
            'cost_price' => fake()->randomFloat(2, 30, 500),
            'status' => Product::STATUS_ACTIVE,
            'is_featured' => false,
            'published_at' => now(),
            'low_stock_threshold' => 5,
            'weight_grams' => fake()->numberBetween(100, 2000),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => Product::STATUS_DRAFT,
            'published_at' => null,
        ]);
    }
}
