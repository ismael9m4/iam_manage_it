<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

/**
 * Habilita el módulo laboratory (Laboratorio) en Fase 5. Idempotente.
 */
class EnablePhase5ModulesSeeder extends Seeder
{
    public function run(): void
    {
        Module::query()
            ->where('key', 'laboratory')
            ->update(['enabled' => true]);
    }
}
