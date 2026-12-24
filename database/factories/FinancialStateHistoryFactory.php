<?php

namespace Database\Factories;

use App\Enums\FinancialStatus;
use App\Models\Client;
use App\Models\FinancialStateHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialStateHistory>
 */
class FinancialStateHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'to_status' => FinancialStatus::AlDay,
            'reason' => fake()->sentence(),
            'actor_user' => null,
            'created_at' => now(),
        ];
    }
}
