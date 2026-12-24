<?php

namespace Database\Factories;

use App\Enums\LabelKind;
use App\Enums\LabelSizePreset;
use App\Models\LabelGeneration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabelGeneration>
 */
class LabelGenerationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kind' => fake()->randomElement(LabelKind::values()),
            'requested_by' => User::factory(),
            'criteria' => ['description' => fake()->sentence()],
            'copies' => 1,
            'size_preset' => LabelSizePreset::Medium->value,
            'output_format' => 'pdf',
            'created_at' => fake()->dateTimeBetween('-1 month'),
        ];
    }
}
