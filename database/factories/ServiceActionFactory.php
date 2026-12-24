<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceAction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceAction>
 */
class ServiceActionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            // Cumple CHECK: custom_label es not null (o technical_action_id).
            'custom_label' => fake()->words(3, true),
        ];
    }
}
