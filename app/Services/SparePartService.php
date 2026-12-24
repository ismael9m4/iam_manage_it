<?php

namespace App\Services;

use App\Models\BudgetItem;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de dominio de SpareParts (Fase 6, catálogo simple #28).
 * Stock básico SIN movimientos V1 (DECISIONS P19); `active` como baja lógica.
 * No se borra un repuesto referenciado por budget_items (integridad del snapshot).
 */
class SparePartService
{
    public function create(array $data, ?User $user): SparePart
    {
        return DB::transaction(function () use ($data) {
            $part = SparePart::create($data);

            AuditLogger::log('spare_parts.create', 'spare_parts', $part, null,
                ['code' => $part->code, 'name' => $part->name, 'price' => $part->price],
                'Alta de repuesto', request());

            return $part;
        });
    }

    public function update(SparePart $part, array $data, ?User $user): SparePart
    {
        return DB::transaction(function () use ($part, $data) {
            $old = $part->getAttributes();
            $part->fill($data);
            $part->save();

            AuditLogger::log('spare_parts.update', 'spare_parts', $part, $old,
                $part->getAttributes(), 'Modificación de repuesto', request());

            return $part;
        });
    }

    /**
     * Delete solo si no está referenciado por ningún presupuesto (snapshot #27/#29).
     * De lo contrario se sugiere baja lógica (active=false).
     */
    public function delete(SparePart $part, ?User $user): void
    {
        DB::transaction(function () use ($part) {
            if (BudgetItem::where('spare_part_id', $part->id)->exists()) {
                throw new \LogicException('El repuesto está referenciado por presupuestos y no puede borrarse; use baja lógica (inactivo).');
            }

            $before = $part->getAttributes();
            $part->delete();

            AuditLogger::log('spare_parts.delete', 'spare_parts', $part, $before, null,
                'Baja de repuesto', request());
        });
    }

    public function toggleActive(SparePart $part, ?User $user): SparePart
    {
        return DB::transaction(function () use ($part) {
            $old = $part->getAttributes();
            $part->active = ! $part->active;
            $part->save();

            AuditLogger::log('spare_parts.update', 'spare_parts', $part, $old,
                $part->getAttributes(), $part->active ? 'Repuesto reactivado' : 'Repuesto dado de baja', request());

            return $part;
        });
    }
}
