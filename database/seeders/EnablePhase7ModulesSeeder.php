<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

/**
 * Habilita los módulos qr_labels y guarantees (Fase 7).
 * Idempotente.
 */
class EnablePhase7ModulesSeeder extends Seeder
{
    public function run(): void
    {
        Module::query()
            ->whereIn('key', ['qr_labels', 'guarantees'])
            ->update(['enabled' => true]);
    }
}
