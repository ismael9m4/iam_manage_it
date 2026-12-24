<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\LaboratoryEntry;
use App\Models\LaboratoryEntryEquipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaboratoryEntryEquipment>
 */
class LaboratoryEntryEquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'laboratory_entry_id' => LaboratoryEntry::factory(),
            'equipment_id' => Equipment::factory(),
            'condition_in' => fake()->sentence(4),
            'condition_out' => null,
            'observations' => fake()->optional()->sentence(),
        ];
    }
}
