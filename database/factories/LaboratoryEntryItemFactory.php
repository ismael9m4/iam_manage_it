<?php

namespace Database\Factories;

use App\Models\LaboratoryEntryEquipment;
use App\Models\LaboratoryEntryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaboratoryEntryItem>
 */
class LaboratoryEntryItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'laboratory_entry_equipment_id' => LaboratoryEntryEquipment::factory(),
            'name' => fake()->word(),
            'quantity' => fake()->numberBetween(1, 5),
            'condition' => fake()->optional()->sentence(3),
            'returned_at' => null,
        ];
    }

    public function returned(): static
    {
        return $this->state(['returned_at' => fake()->dateTimeThisYear()]);
    }
}
