<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => 'shipping',
            'full_name' => fake()->name(),
            'line_1' => fake()->streetAddress(),
            'line_2' => null,
            'city' => 'London',
            'county' => 'Greater London',
            'postcode' => 'E1 6RF',
            'country_code' => 'GB',
            'phone' => '07700 900123',
            'is_default_shipping' => false,
            'is_default_billing' => false,
        ];
    }
}
