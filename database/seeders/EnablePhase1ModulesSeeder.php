<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

/**
 * Habilita los módulos necesarios para Fase 1.
 * Idempotente: no modifica el estado de módulos ya activados.
 */
class EnablePhase1ModulesSeeder extends Seeder
{
    public function run(): void
    {
        // El módulo affiliations se gestiona en Fase 1 (planes, plan_items, afiliaciones).
        Module::query()
            ->whereIn('key', ['clients', 'affiliations'])
            ->update(['enabled' => true]);
    }
}
