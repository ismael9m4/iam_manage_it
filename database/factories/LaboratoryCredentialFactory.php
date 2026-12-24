<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\LaboratoryCredential;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaboratoryCredential>
 */
class LaboratoryCredentialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'label' => fake()->word(),
            'username_encrypted' => fake()->userName(),
            'secret_encrypted' => fake()->password(12, 20),
            'notes_encrypted' => fake()->optional()->sentence(),
        ];
    }
}
