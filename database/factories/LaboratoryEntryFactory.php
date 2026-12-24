<?php

namespace Database\Factories;

use App\Enums\LaboratoryEntryStatus;
use App\Models\Client;
use App\Models\LaboratoryEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaboratoryEntry>
 */
class LaboratoryEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'LAB-'.str_pad((string) fake()->unique()->numberBetween(1, 9999999), 7, '0', STR_PAD_LEFT),
            'client_id' => Client::factory(),
            'status' => LaboratoryEntryStatus::Open,
            'problem_report' => fake()->optional()->sentence(),
            'intake_notes' => fake()->optional()->sentence(),
            'entry_datetime' => fake()->dateTimeThisYear(),
            'receipt_printed_at' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function inProgress(): static
    {
        return $this->state(['status' => LaboratoryEntryStatus::InProgress]);
    }

    public function readyForPickup(): static
    {
        return $this->state(['status' => LaboratoryEntryStatus::ReadyForPickup]);
    }

    public function closed(): static
    {
        return $this->state([
            'status' => LaboratoryEntryStatus::Closed,
            'exit_datetime' => fake()->dateTimeThisYear(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => LaboratoryEntryStatus::Cancelled]);
    }
}
