<?php

namespace Database\Factories;

use App\Enums\LabelKind;
use App\Models\LabelTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabelTemplate>
 */
class LabelTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Sticker equipo', 'Etiqueta inventario', 'Etiqueta relevamiento', 'Etiqueta mantenimiento']).' '.fake()->bothify('##'),
            'kind' => fake()->randomElement(LabelKind::values()),
            'layout_config' => ['show_internal_code' => true, 'show_brand' => true, 'show_organization' => true],
            'active' => true,
        ];
    }
}
