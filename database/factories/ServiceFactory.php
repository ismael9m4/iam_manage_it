<?php

namespace Database\Factories;

use App\Enums\ServicePriority;
use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Models\Client;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'OS-'.str_pad((string) fake()->unique()->numberBetween(1, 9999999), 7, '0', STR_PAD_LEFT),
            'client_id' => Client::factory(),
            'service_type' => ServiceType::Corrective,
            'priority' => ServicePriority::Normal,
            'status' => ServiceStatus::Pending,
            'requested_at' => fake()->dateTimeThisYear(),
            'problem_description' => fake()->optional()->sentence(),
            'created_by' => null,
        ];
    }

    public function scheduled(): static
    {
        return $this->state(['status' => ServiceStatus::Scheduled]);
    }

    public function assigned(): static
    {
        return $this->state(['status' => ServiceStatus::Assigned]);
    }

    public function inProgress(): static
    {
        return $this->state(['status' => ServiceStatus::InProgress]);
    }
}
