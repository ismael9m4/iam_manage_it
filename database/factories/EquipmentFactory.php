<?php

namespace Database\Factories;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\EquipmentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'internal_code' => 'EQ-'.str_pad((string) fake()->unique()->numberBetween(1, 9999999), 7, '0', STR_PAD_LEFT),
            'equipment_type_id' => EquipmentType::factory(),
            'brand' => fake()->randomElement(['HP', 'Dell', 'Lenovo', 'Epson', 'Samsung']),
            'model' => fake()->bothify('??####'),
            'serial_number' => fake()->unique()->bothify('SN-########'),
            'status' => EquipmentStatus::Active,
            'condition' => EquipmentCondition::Good,
            'location_description' => fake()->optional()->sentence(3),
        ];
    }

    public function forClient(Client $client): static
    {
        return $this->state(['owner_client_id' => $client->id]);
    }

    public function terminal(string $status): static
    {
        return $this->state(['status' => $status]);
    }
}
