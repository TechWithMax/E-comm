<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    protected $model = Address::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'label' => 'Home',
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => fake()->numerify('0##########'),
            'country' => 'GH',
            'region' => 'Greater Accra',
            'city' => 'Accra',
            'line1' => fake()->streetAddress(),
            'postal_code' => fake()->postcode(),
            'is_default_shipping' => true,
            'is_default_billing' => true,
        ];
    }
}
