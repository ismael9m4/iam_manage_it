<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

/**
 * Habilita el módulo appointments (Agenda) en Fase 4.
 * services y specialists ya se habilitan en ModuleSeeder. Idempotente.
 */
class EnablePhase4ModulesSeeder extends Seeder
{
    public function run(): void
    {
        Module::query()
            ->where('key', 'appointments')
            ->update(['enabled' => true]);
    }
}
