<?php

namespace Database\Factories;

use App\Models\SparePart;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SparePart>
 */
class SparePartFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->bothify('??-???-##')),
            'name' => fake()->words(2, true),
            'category' => fake()->optional()->word(),
            'compatible_brand' => fake()->optional()->word(),
            'cost' => fake()->randomFloat(2, 10, 50000),
            'price' => fake()->randomFloat(2, 10, 80000),
            'stock' => fake()->optional()->numberBetween(0, 100),
            'min_stock' => fake()->optional()->numberBetween(0, 10),
            'supplier_id' => null,
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }

    public function withSupplier(): static
    {
        return $this->state(['supplier_id' => Supplier::factory()]);
    }
}
