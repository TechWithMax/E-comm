<?php

namespace Database\Factories;

use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Size>
 */
class SizeFactory extends Factory
{
    protected $model = Size::class;

    public function definition(): array
    {
        $code = fake()->unique()->bothify('S##');

        return [
            'name' => 'Size '.$code,
            'code' => $code,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
