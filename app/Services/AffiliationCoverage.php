<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlanItem;
use Illuminate\Support\Collection;

/**
 * Reglas de cobertura de planes (D023).
 *
 * Límites: `plan_items(plan_id, equipment_type_id, quantity)` — nada hardcodeado.
 * Excedente = cantidad de equipos cubribles que supera el límite por tipo.
 *
 * Dependencia documentada de Fase 3: la lista de "equipos cubribles" (pertenecientes
 * al cliente, asociados a la afiliación vigente y con estado NO terminal) proviene del
 * dominio Equipment. Este servicio recibe conteos ya filtrados por tipo de equipo y
 * aplica la regla pura (límite vs cantidad), manteniéndola explícita y testeable.
 */
class AffiliationCoverage
{
    /**
     * @param  array<int, int>  $equipmentCountsByType  equipment_type_id => cantidad de cubribles
     * @return array<string, mixed>
     */
    public function analyze(Plan $plan, array $equipmentCountsByType): array
    {
        // Requiere `items` y `items.equipmentType` precargados por el llamador
        // (el controlador hace eager-load; así el servicio es puro y testeable).
        $lines = $plan->items->map(function (PlanItem $item) use ($equipmentCountsByType) {
            $equipmentTypeId = $item->equipment_type_id;
            $count = (int) ($equipmentCountsByType[$equipmentTypeId] ?? 0);
            $limit = $item->quantity;

            return [
                'equipment_type_id' => $equipmentTypeId,
                'equipment_type_name' => $item->equipmentType?->name,
                'limit' => $limit,
                'equipment_count' => $count,
                'covered' => min($count, $limit),
                'excedente' => max($count - $limit, 0),
            ];
        });

        $excedentes = $lines->where('excedente', '>', 0)->values();

        return [
            'total_covered' => $lines->sum('covered'),
            'total_excedente' => $excedentes->sum('excedente'),
            'has_excedente' => $excedentes->isNotEmpty(),
            'lines' => $lines,
            'excedentes' => $excedentes,
        ];
    }

    /**
     * @return Collection<int, PlanItem>
     */
    public function coveredItemKeys(Plan $plan, array $equipmentCountsByType): Collection
    {
        return $this->analyze($plan, $equipmentCountsByType)['excedentes'];
    }
}
