<?php

namespace Database\Seeders;

use App\Models\EquipmentType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Tipos de equipo base (canónicos de Fase 1).
 * Los límites de cobertura son por plan (plan_items), no aquí.
 */
class EquipmentTypeSeeder extends Seeder
{
    private array $equipmentTypes = [
        'PC de Escritorio',
        'Notebook',
        'Servidor',
        'Impresora',
        'Scanner',
        'Router / Red',
        'Monitor',
        'Tablet',
        'Equipo Médico',
        'UPS / Energía',
    ];

    public function run(): void
    {
        foreach ($this->equipmentTypes as $name) {
            EquipmentType::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'active' => true,
                ]
            );
        }
    }
}
