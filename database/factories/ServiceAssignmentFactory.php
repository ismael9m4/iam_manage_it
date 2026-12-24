<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceAssignment;
use App\Models\Specialist;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceAssignment>
 */
class ServiceAssignmentFactory extends Factory
{
    public function definition(): array
    {
        $user = User::factory()->create();

        return [
            'service_id' => Service::factory(),
            'specialist_id' => Specialist::factory(),
            'assigned_by' => $user->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ];
    }
}
