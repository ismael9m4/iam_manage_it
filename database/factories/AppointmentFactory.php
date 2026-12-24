<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        $user = User::factory()->create();
        $starts = fake()->dateTimeBetween('now', '+30 days');

        return [
            'service_id' => Service::factory(),
            'starts_at' => $starts,
            'ends_at' => (clone $starts)->modify('+1 hour'),
            'status' => 'scheduled',
            'created_by' => $user->id,
        ];
    }
}
