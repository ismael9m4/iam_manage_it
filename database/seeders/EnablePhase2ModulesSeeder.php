<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Habilita el módulo financial (Fase 2) y agrega settings de morosidad configurables.
 * Idempotente: no modifica el estado de módulos ya activados ni sobreescribe settings existentes.
 */
class EnablePhase2ModulesSeeder extends Seeder
{
    public function run(): void
    {
        Module::query()
            ->where('key', 'financial')
            ->update(['enabled' => true]);

        // Parámetros de morosidad configurables (#78/#79), leídos por FinancialStateEngine.
        // No se inventa ningún parámetro ausente; solo se siembran con defaults documentados.
        $defaults = [
            'financial.grace_days' => 0,
            'financial.delinquent_min_debt' => 0,
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'financial']
            );
        }
    }
}
