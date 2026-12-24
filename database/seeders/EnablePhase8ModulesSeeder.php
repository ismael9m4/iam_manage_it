<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

/**
 * Habilita los módulos reports y notifications (Fase 8).
 * Idempotente.
 */
class EnablePhase8ModulesSeeder extends Seeder
{
    public function run(): void
    {
        Module::query()
            ->whereIn('key', ['reports', 'notifications'])
            ->update(['enabled' => true]);
    }
}
