<?php

namespace Database\Factories;

use App\Enums\BudgetStatus;
use App\Models\Budget;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'PRE-'.str_pad((string) fake()->unique()->numberBetween(1, 9999999), 7, '0', STR_PAD_LEFT),
            'client_id' => Client::factory(),
            'issue_date' => fake()->date(),
            'valid_until' => fake()->boolean(70) ? fake()->dateTimeThisYear()->format('Y-m-d') : null,
            'status' => BudgetStatus::Draft,
            'currency' => 'ARS',
            'subtotal' => 0,
            'discount_total' => 0,
            'tax_rate' => 21,
            'tax_amount' => 0,
            'total' => 0,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function sent(): static
    {
        return $this->state(['status' => BudgetStatus::Sent]);
    }

    public function approved(): static
    {
        return $this->state([
            'status' => BudgetStatus::Approved,
            'approved_at' => fake()->dateTimeThisYear(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => BudgetStatus::Rejected]);
    }

    public function expired(): static
    {
        return $this->state(['status' => BudgetStatus::Expired]);
    }

    public function converted(): static
    {
        return $this->state(['status' => BudgetStatus::Converted]);
    }
}
