<?php

namespace Database\Factories;

use App\Enums\SpecialistProfessionalType;
use App\Models\Specialist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Specialist>
 */
class SpecialistFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'dni' => fake()->unique()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            // POST-F9 #6: phone siempre presente (el técnico debe tener un contacto);
            // mobile opcional. Sustituye a optional() que podía dejar ambos nulos.
            'phone' => fake()->e164PhoneNumber(),
            'mobile' => fake()->optional()->e164PhoneNumber(),
            'professional_type' => SpecialistProfessionalType::Technician,
            'has_mobility' => false,
            'status' => 'active',
        ];
    }
}
