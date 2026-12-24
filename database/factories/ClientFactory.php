<?php

namespace Database\Factories;

use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Enums\FinancialStatus;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => ClientType::Person,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birthdate' => fake()->date(),
            'dni' => fake()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'mobile' => fake()->phoneNumber(),
            'address_street' => fake()->streetAddress(),
            'address_city' => fake()->city(),
            'address_province' => fake()->state(),
            'address_postal_code' => fake()->postcode(),
            'address_country' => 'AR',
            'status' => ClientStatus::Active,
            'financial_status' => FinancialStatus::AlDay,
        ];
    }

    public function company(): static
    {
        return $this->state([
            'type' => ClientType::Company,
            'company_name' => fake()->company(),
            'trade_name' => fake()->company(),
            'cuit' => fake()->numerify('30-########-#'),
            'first_name' => null,
            'last_name' => null,
            'dni' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['status' => ClientStatus::Inactive]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => ClientStatus::Suspended]);
    }
}
