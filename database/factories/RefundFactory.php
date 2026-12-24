<?php

namespace Database\Factories;

use App\Enums\RefundReasonCategory;
use App\Enums\RefundStatus;
use App\Models\Client;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'amount' => fake()->randomFloat(2, 1, 50000),
            'reason_category' => RefundReasonCategory::CreditBalance,
            'reason' => fake()->sentence(),
            'status' => RefundStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(['status' => RefundStatus::Approved]);
    }

    public function executed(): static
    {
        return $this->state(['status' => RefundStatus::Executed]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => RefundStatus::Rejected]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => RefundStatus::Cancelled]);
    }
}
