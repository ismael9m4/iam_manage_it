<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

/**
 * Habilita los módulos budgets y spare_parts (Presupuestos + Repuestos) en Fase 6.
 * Idempotente.
 */
class EnablePhase6ModulesSeeder extends Seeder
{
    public function run(): void
    {
        Module::query()
            ->whereIn('key', ['budgets', 'spare_parts'])
            ->update(['enabled' => true]);
    }
}
