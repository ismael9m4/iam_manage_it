<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'trade_name' => fake()->company(),
            'tax_id' => '30-'.fake()->numerify('########').'-'.fake()->randomDigit(),
            'phone' => '+54911'.fake()->numerify('########'),
            'email' => fake()->companyEmail(),
            'address_country' => 'AR',
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
