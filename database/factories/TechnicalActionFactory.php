<?php

namespace Database\Factories;

use App\Enums\TechnicalActionCategory;
use App\Models\TechnicalAction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TechnicalAction>
 */
class TechnicalActionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(TechnicalActionCategory::values()),
            'name' => fake()->unique()->words(2, true),
            'active' => true,
        ];
    }
}
