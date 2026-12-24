<?php

namespace Database\Factories;

use App\Models\EquipmentType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EquipmentType>
 */
class EquipmentTypeFactory extends Factory
{
    public function definition(): array
    {
        // unique(): dos factories en el mismo test no pueden colisionar en slug/name.
        $name = fake()->unique()->randomElement(['PC de Escritorio', 'Notebook', 'Servidor', 'Impresora', 'Equipo Médico', 'UPS']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
