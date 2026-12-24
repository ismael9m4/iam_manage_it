<?php

namespace Database\Seeders;

use App\Models\EquipmentType;
use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Planes demo de Fase 1 (canónicos/separados de los tipos de equipo).
 * Incluye plan_items como ejemplo de límites por tipo (D023).
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $types = EquipmentType::pluck('id', 'slug');

        if ($types->isEmpty()) {
            $this->command->info('EquipmentTypeSeeder debe ejecutarse antes de PlanSeeder.');

            return;
        }

        $plans = [
            [
                'name' => 'Plan Básico Empresa',
                'description' => 'Cobertura esencial para empresas pequeñas.',
                'monthly_price' => 45000.00,
                'active' => true,
                'items' => [
                    ['equipment_type_id' => $types['pc-de-escritorio'] ?? $types->first(), 'quantity' => 10],
                    ['equipment_type_id' => $types['impresora'] ?? $types->first(), 'quantity' => 2],
                ],
            ],
            [
                'name' => 'Plan Estándar Corporativo',
                'description' => 'Cobertura flexible para organizaciones medianas.',
                'monthly_price' => 98000.00,
                'active' => true,
                'items' => [
                    ['equipment_type_id' => $types['pc-de-escritorio'] ?? $types->first(), 'quantity' => 25],
                    ['equipment_type_id' => $types['notebook'] ?? $types->first(), 'quantity' => 10],
                    ['equipment_type_id' => $types['servidor'] ?? $types->first(), 'quantity' => 2],
                    ['equipment_type_id' => $types['impresora'] ?? $types->first(), 'quantity' => 5],
                ],
            ],
            [
                'name' => 'Plan Premium Full Service',
                'description' => 'Cobertura total con soporte extendido.',
                'monthly_price' => 185000.00,
                'active' => true,
                'items' => [
                    ['equipment_type_id' => $types['pc-de-escritorio'] ?? $types->first(), 'quantity' => 50],
                    ['equipment_type_id' => $types['notebook'] ?? $types->first(), 'quantity' => 30],
                    ['equipment_type_id' => $types['servidor'] ?? $types->first(), 'quantity' => 5],
                    ['equipment_type_id' => $types['impresora'] ?? $types->first(), 'quantity' => 10],
                    ['equipment_type_id' => $types['router-red'] ?? $types->first(), 'quantity' => 8],
                ],
            ],
        ];

        foreach ($plans as $planData) {
            $items = $planData['items'];
            unset($planData['items']);

            $plan = Plan::firstOrCreate(
                ['name' => $planData['name']],
                $planData
            );

            if ($plan->items()->exists()) {
                continue;
            }

            foreach ($items as $item) {
                $plan->items()->create([
                    'equipment_type_id' => $item['equipment_type_id'],
                    'quantity' => $item['quantity'],
                ]);
            }
        }
    }
}
