<?php

namespace Database\Factories;

use App\Models\EquipmentType;
use App\Models\Plan;
use App\Models\PlanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanItem>
 */
class PlanItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'equipment_type_id' => EquipmentType::factory(),
            'quantity' => fake()->numberBetween(1, 50),
        ];
    }
}
