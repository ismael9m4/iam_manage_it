<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\LabelGeneration;
use App\Models\LabelGenerationItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabelGenerationItem>
 */
class LabelGenerationItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'generation_id' => LabelGeneration::factory(),
            'equipment_id' => Equipment::factory(),
            'service_id' => null,
            'created_at' => now(),
        ];
    }
}
