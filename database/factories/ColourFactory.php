<?php

namespace Database\Factories;

use App\Models\Colour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Colour>
 */
class ColourFactory extends Factory
{
    protected $model = Colour::class;

    public function definition(): array
    {
        return [
            'name' => str(fake()->unique()->colorName())->title()->toString(),
            'hex_code' => fake()->hexColor(),
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
