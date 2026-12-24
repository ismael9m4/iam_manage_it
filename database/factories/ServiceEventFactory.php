<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceEvent>
 */
class ServiceEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'event_type' => 'service.created',
            'from_value' => null,
            'to_value' => 'pending',
            'created_at' => now(),
        ];
    }
}
