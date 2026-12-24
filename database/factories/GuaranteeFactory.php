<?php

namespace Database\Factories;

use App\Enums\GuaranteePeriodUnit;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Guarantee;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guarantee>
 */
class GuaranteeFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-2 years', '-1 month');
        $unit = fake()->randomElement([GuaranteePeriodUnit::Days->value, GuaranteePeriodUnit::Months->value, GuaranteePeriodUnit::Years->value]);
        $value = fake()->randomElement([30, 60, 90, 6, 12]);
        $end = match ($unit) {
            'days' => (clone $start)->modify("+{$value} days"),
            'months' => (clone $start)->modify("+{$value} months"),
            'years' => (clone $start)->modify("+{$value} years"),
            default => $start,
        };

        return [
            'service_id' => Service::factory(),
            'equipment_id' => Equipment::factory(),
            'client_id' => Client::factory(),
            'start_date' => $start,
            'period_value' => $value,
            'period_unit' => $unit,
            'end_date' => $end,
            'status' => 'active',
            'sticker_generated_at' => null,
        ];
    }

    public function annulled(): static
    {
        return $this->state(fn () => [
            'status' => 'annulled',
            'annulled_at' => now(),
            'annulled_reason' => 'Baja por prueba',
            'annulled_by' => User::factory(),
        ]);
    }
}
