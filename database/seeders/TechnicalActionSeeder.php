<?php

namespace Database\Seeders;

use App\Models\TechnicalAction;
use Illuminate\Database\Seeder;

/**
 * Catálogo inicial de acciones técnicas estandarizadas (#97, DATABASE.md technical_actions).
 * Conjunto mínimo y razonable; idempotente (firstOrCreate por category+name).
 */
class TechnicalActionSeeder extends Seeder
{
    private array $catalog = [
        'software' => ['Instalación de sistema operativo', 'Actualización de software', 'Configuración de correo'],
        'hardware' => ['Reemplazo de componente', 'Limpieza interna', 'Cambio de fuente de alimentación'],
        'maintenance' => ['Mantenimiento preventivo', 'Calibración', 'Diagnóstico de equipo'],
        'network' => ['Configuración de red', 'Cableado', 'Diagnóstico de conectividad'],
        'survey' => ['Relevamiento de equipo', 'Inventario de sitio'],
        'other' => ['Asesoramiento', 'Otra intervención'],
    ];

    public function run(): void
    {
        foreach ($this->catalog as $category => $names) {
            foreach ($names as $name) {
                TechnicalAction::firstOrCreate(
                    ['category' => $category, 'name' => $name],
                    ['active' => true]
                );
            }
        }
    }
}
