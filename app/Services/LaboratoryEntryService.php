<?php

namespace App\Services;

use App\Enums\EquipmentStatus;
use App\Enums\LaboratoryEntryStatus;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentHistory;
use App\Models\LaboratoryEntry;
use App\Models\LaboratoryEntryEquipment;
use App\Models\LaboratoryEntryStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de dominio de Laboratory (Fase 5).
 * - Número LAB-000001 permanente vía document_sequences (D017).
 * - Ingreso multi-equipo (D011): puente entry↔equipment + accesorios por equipo.
 * - Máquina de estados validada (STATE-MACHINES.md LaboratoryEntry, D021) + historial +
 *   auditoría (D016).
 * - Egreso (#26): irreversible, condiciones de salida POR EQUIPO y verificación de
 *   accesorios devueltos.
 * - Sincroniza equipment.status = in_laboratory/active y equipment_history (D018).
 */
class LaboratoryEntryService
{
    /**
     * Alta de ingreso: número LAB-, equipos + accesorios, historial + auditoría +
     * equipos a in_laboratory (D018).
     *
     * @param  array<int, array{equipment_id:int, condition_in:string, items?:array<int, array{name:string, quantity:int}>}>  $equipmentLines
     */
    public function create(array $data, array $equipmentLines, ?User $user): LaboratoryEntry
    {
        return DB::transaction(function () use ($data, $equipmentLines, $user) {
            $number = $this->nextNumber();

            $entry = LaboratoryEntry::create($data + [
                'number' => $number,
                'status' => LaboratoryEntryStatus::Open->value,
                'entry_datetime' => $data['entry_datetime'] ?? now(),
                'received_by' => $data['received_by'] ?? $user?->id,
                'created_by' => $user?->id,
            ]);

            $this->syncEquipment($entry, $equipmentLines, $user);

            $this->recordStatusHistory($entry, LaboratoryEntryStatus::Open, LaboratoryEntryStatus::Open, $user,
                'Ingreso registrado en laboratorio');

            AuditLogger::log('laboratory.create', 'laboratory', $entry, null,
                ['number' => $number, 'client_id' => $entry->client_id, 'status' => $entry->status],
                'Alta de ingreso de laboratorio', request());

            return $entry;
        });
    }

    /**
     * Actualización de datos descriptivos y líneas de equipo (no incluye estado,
     * que tiene operaciones dedicadas). Terminales no se actualizan.
     *
     * @param  array<int, array{equipment_id:int, condition_in:string, items?:array<int, array{name:string, quantity:int}>}>|null  $equipmentLines  null = no tocar equipos
     */
    public function update(LaboratoryEntry $entry, array $data, ?array $equipmentLines = null, ?User $user = null): LaboratoryEntry
    {
        return DB::transaction(function () use ($entry, $data, $equipmentLines, $user) {
            if ($entry->status->isTerminal()) {
                throw new \LogicException('No se puede modificar un ingreso cerrado o cancelado.');
            }

            $old = $entry->getAttributes();
            $entry->fill($data);
            $entry->updated_by = $user?->id;
            $entry->save();

            if ($equipmentLines !== null) {
                $this->syncEquipment($entry, $equipmentLines, $user);
            }

            AuditLogger::log('laboratory.update', 'laboratory', $entry, $old,
                $entry->getAttributes(), 'Modificación de ingreso de laboratorio', request());

            return $entry;
        });
    }

    /**
     * Transición de estado según STATE-MACHINES.md LaboratoryEntry. Registra el historial
     * de estados (D016) y auditoría. Al egreso (closed) aplica las reglas #26.
     *
     * @param  array<string, mixed>  $extra  exit_datetime/exit_technician/diagnosis/work_performed/
     *                                       final_condition/exit_notes + items devueltos (ver closeEgress)
     */
    public function changeStatus(LaboratoryEntry $entry, LaboratoryEntryStatus $to, array $extra = [], ?User $user = null): LaboratoryEntry
    {
        return DB::transaction(function () use ($entry, $to, $extra, $user) {
            $from = $entry->status;

            if ($from === $to) {
                return $entry;
            }

            if (! $from->canTransitionTo($to)) {
                throw new \LogicException("Transición de estado inválida: {$from->value} → {$to->value}");
            }

            // Egreso (#26): prepara los campos de salida y valida condiciones por equipo y accesorios.
            if ($to === LaboratoryEntryStatus::Closed) {
                $entry->fill($this->egressFields($entry, $extra, $user));
                $this->markReturnedItems($entry, $extra['returned_items'] ?? []);
            }

            $entry->status = $to->value;
            $entry->updated_by = $user?->id;
            $entry->save();

            $this->recordStatusHistory($entry, $from, $to, $user, $extra['reason'] ?? null);

            $action = match ($to) {
                LaboratoryEntryStatus::Closed => 'laboratory.close_egress',
                LaboratoryEntryStatus::Cancelled => 'laboratory.cancel',
                default => 'laboratory.update',
            };
            AuditLogger::log(
                $action, 'laboratory', $entry,
                ['status' => $from->value], ['status' => $to->value],
                $extra['reason'] ?? 'Cambio de estado del ingreso', request(),
            );

            if ($to === LaboratoryEntryStatus::Closed) {
                $this->restoreEquipmentToActive($entry, 'laboratory.entry_closed', 'Egreso de laboratorio', $user);
            }

            if ($to === LaboratoryEntryStatus::Cancelled) {
                $this->restoreEquipmentToActive($entry, 'laboratory.entry_cancelled', 'Ingreso cancelado', $user);
            }

            return $entry;
        });
    }

    /**
     * Avance operativo (open -> in_progress, in_progress -> ready_for_pickup) con laboratory.update.
     */
    public function advance(LaboratoryEntry $entry, LaboratoryEntryStatus $to, ?User $user = null): LaboratoryEntry
    {
        return $this->changeStatus($entry, $to, [], $user);
    }

    /**
     * Egreso a closed (laboratory.close_egress). #26: fecha, técnico responsable,
     * diagnóstico, trabajo, condiciones de salida POR EQUIPO y verificación de accesorios.
     */
    public function closeEgress(LaboratoryEntry $entry, array $data, ?User $user): LaboratoryEntry
    {
        return $this->changeStatus($entry, LaboratoryEntryStatus::Closed, $data, $user);
    }

    /**
     * Cancelación administrativa (laboratory.cancel): motivo OBLIGATORIO (STATE-MACHINES).
     */
    public function cancel(LaboratoryEntry $entry, ?string $reason, ?User $user): LaboratoryEntry
    {
        if (! $reason) {
            throw new \LogicException('La cancelación de un ingreso requiere un motivo.');
        }

        return $this->changeStatus($entry, LaboratoryEntryStatus::Cancelled, ['reason' => $reason], $user);
    }

    /**
     * Marca el comprobante como impreso (#25); PDF diferido a las fases de documentos (D028).
     */
    public function printReceipt(LaboratoryEntry $entry, ?User $user): LaboratoryEntry
    {
        return DB::transaction(function () use ($entry, $user) {
            $entry->update([
                'receipt_printed_at' => $entry->receipt_printed_at ?? now(),
                'updated_by' => $user?->id,
            ]);

            AuditLogger::log('laboratory.receipt_printed', 'laboratory', $entry, null,
                ['receipt_printed_at' => $entry->receipt_printed_at], 'Impresión de comprobante', request());

            return $entry;
        });
    }

    /**
     * Reemplaza las líneas de equipo del ingreso validando coherencia de propietario (D024)
     * y estado operativo del equipo. Idempotente sobre {entry, equipment}.
     *
     * @param  array<int, array{equipment_id:int, condition_in:string, items?:array<int, array{name:string, quantity:int}>}>  $lines
     */
    protected function syncEquipment(LaboratoryEntry $entry, array $lines, ?User $user): void
    {
        $ids = array_values(array_filter(array_map(fn ($l) => (int) ($l['equipment_id'] ?? 0), $lines)));

        if ($ids === []) {
            throw new \LogicException('El ingreso debe incluir al menos un equipo.');
        }

        $equipment = Equipment::withTrashed()->whereIn('id', $ids)->get();

        if ($equipment->count() !== count(array_unique($ids))) {
            throw new \LogicException('Uno o más equipos seleccionados no existen.');
        }

        foreach ($equipment as $item) {
            if ($item->status?->isTerminal()) {
                throw new \LogicException("El equipo {$item->internal_code} está en estado terminal y no puede ingresar a laboratorio.");
            }

            // POST-F9 #8: casts (int) para la coherencia de propietario (PG devuelve string por PDO).
            if ($item->owner_client_id !== null && (int) $item->owner_client_id !== (int) $entry->client_id) {
                throw new \LogicException("El equipo {$item->internal_code} no pertenece al cliente del ingreso.");
            }
        }

        // Reemplazo manteniendo UNIQUE({entry,equipment}): las filas existentes se conservan
        // si siguen en la lista; el resto se descarta (apart from already-registered).
        $existing = $entry->entryEquipment()->get()->keyBy('equipment_id');
        $seen = [];

        foreach ($lines as $line) {
            $equipmentId = (int) $line['equipment_id'];
            if (in_array($equipmentId, $seen, true)) {
                continue;
            }
            $seen[] = $equipmentId;

            $row = $existing->get($equipmentId);
            if ($row) {
                $row->update([
                    'condition_in' => $line['condition_in'] ?? $row->condition_in,
                    'observations' => $line['observations'] ?? $row->observations,
                ]);
            } else {
                $row = LaboratoryEntryEquipment::create([
                    'laboratory_entry_id' => $entry->id,
                    'equipment_id' => $equipmentId,
                    'condition_in' => $line['condition_in'] ?? 'Sin observaciones',
                    'observations' => $line['observations'] ?? null,
                ]);
            }

            // Accesorios por equipo: la fila se re-sincroniza en create (primer alta).
            $this->syncItems($row, $line['items'] ?? [], $user);
        }

        // Equipos removidos: se desvinculan (nunca se borran).
        $removed = $entry->entryEquipment()->whereNotIn('equipment_id', array_unique($ids))->get();
        foreach ($removed as $row) {
            $row->delete();
        }

        // Los equipos vigentes del ingreso quedan en in_laboratory (D018).
        $this->setEquipmentInLaboratory($entry, $user);
    }

    /**
     * Sincroniza los accesorios de una línea de equipo (solo alta/edición desde la UI).
     *
     * @param  array<int, array{name:string, quantity:int}>  $items
     */
    protected function syncItems(LaboratoryEntryEquipment $row, array $items, ?User $user): void
    {
        // Conserva returned_at de accesorios ya devueltos (p. ej. re-edit previo al egreso).
        $returnedBy = $row->items()->whereNotNull('returned_at')->get()->keyBy('name');

        $row->items()->delete();

        foreach ($items as $item) {
            if (! isset($item['name']) || trim((string) $item['name']) === '') {
                continue;
            }

            $name = trim((string) $item['name']);
            $existing = $returnedBy->get($name);

            $row->items()->create([
                'name' => $name,
                'quantity' => (int) ($item['quantity'] ?? 1),
                'condition' => $item['condition'] ?? null,
                'returned_at' => $existing?->returned_at,
            ]);
        }
    }

    /**
     * Campos de egreso exigidos (#26) según STATE-MACHINES.
     */
    protected function egressFields(LaboratoryEntry $entry, array $extra, ?User $user): array
    {
        $fields = [];

        if ($extra['exit_technician'] ?? null) {
            $fields['exit_technician'] = (int) $extra['exit_technician'];
        }

        $fields['exit_datetime'] = $extra['exit_datetime'] ?? now();
        $fields['diagnosis'] = $extra['diagnosis'] ?? null;
        $fields['work_performed'] = $extra['work_performed'] ?? null;
        $fields['final_condition'] = $extra['final_condition'] ?? null;
        $fields['exit_notes'] = $extra['exit_notes'] ?? null;

        // Condiciones de salida POR EQUIPO (#26).
        $conditionOut = $extra['equipment_conditions'] ?? [];
        foreach ($entry->entryEquipment as $row) {
            $value = $conditionOut[$row->equipment_id] ?? null;
            if (! $value) {
                throw new \LogicException('El egreso requiere registrar la condición de salida de todos los equipos.');
            }
            $row->update(['condition_out' => $value]);
        }

        return $fields;
    }

    /**
     * Verificación de accesorios devueltos (#26): cada accesorio debe marcarse devuelto.
     *
     * @param  array<int, int>  $returnedItemIds
     */
    protected function markReturnedItems(LaboratoryEntry $entry, array $returnedItemIds): void
    {
        $ids = array_values(array_filter(array_map('intval', $returnedItemIds)));

        $items = $entry->items()->get();

        if ($items->isEmpty()) {
            return;
        }

        $pending = $items->reject(fn ($item) => $item->returned_at !== null || in_array($item->id, $ids, true));

        if ($pending->isNotEmpty()) {
            $names = $pending->pluck('name')->implode(', ');
            throw new \LogicException("Accesorios pendientes de devolución: {$names}.");
        }

        foreach ($items as $item) {
            if ($item->returned_at === null && in_array($item->id, $ids, true)) {
                $item->update(['returned_at' => now()]);
            }
        }
    }

    /**
     * Pone los equipos del ingreso en in_laboratory (operación auditable).
     */
    protected function setEquipmentInLaboratory(LaboratoryEntry $entry, ?User $user): void
    {
        foreach ($entry->entryEquipment()->with('equipment')->get() as $row) {
            $equipment = $row->equipment;
            if ($equipment->status === EquipmentStatus::InLaboratory) {
                continue;
            }

            $old = $equipment->status;
            $equipment->update(['status' => EquipmentStatus::InLaboratory->value]);

            $this->feedEquipmentHistory($equipment, 'laboratory.entry_opened', 'Ingreso a laboratorio', $user, [
                'from_status' => $old?->value,
                'to_status' => EquipmentStatus::InLaboratory->value,
                'laboratory_number' => $entry->number,
                'entry_id' => $entry->id,
            ]);

            AuditLogger::log('equipment.status_changed', 'equipment', $equipment,
                ['status' => $old?->value], ['status' => EquipmentStatus::InLaboratory->value],
                "Ingreso a laboratorio (LAB {$entry->number})", request());
        }
    }

    /**
     * Devuelve los equipos del ingreso a active (egreso/cancelación), alimentando
     * equipment_history (D018) con origen OBLIGATORIO = el ingreso.
     */
    protected function restoreEquipmentToActive(LaboratoryEntry $entry, string $eventType, string $title, ?User $user): void
    {
        foreach ($entry->entryEquipment()->with('equipment')->get() as $row) {
            $equipment = $row->equipment;
            if ($equipment->status !== EquipmentStatus::InLaboratory) {
                continue;
            }

            $old = $equipment->status;
            $equipment->update(['status' => EquipmentStatus::Active->value]);

            $this->feedEquipmentHistory($equipment, $eventType, $title, $user, [
                'from_status' => $old->value,
                'to_status' => EquipmentStatus::Active->value,
                'laboratory_number' => $entry->number,
                'entry_id' => $entry->id,
            ]);

            AuditLogger::log('equipment.status_changed', 'equipment', $equipment,
                ['status' => $old->value], ['status' => EquipmentStatus::Active->value],
                "{$title} (LAB {$entry->number})", request());
        }
    }

    /**
     * Registra una entrada de historial de estados (D016, APPEND-ONLY).
     */
    protected function recordStatusHistory(LaboratoryEntry $entry, LaboratoryEntryStatus $from, LaboratoryEntryStatus $to, ?User $user, ?string $reason = null): LaboratoryEntryStatusHistory
    {
        return LaboratoryEntryStatusHistory::create([
            'entry_id' => $entry->id,
            'from_status' => $from->value,
            'to_status' => $to->value,
            'reason' => $reason,
            'user_id' => $user?->id,
        ]);
    }

    /**
     * Alimenta equipment_history (D018) con origen OBLIGATORIO = el registro real.
     */
    protected function feedEquipmentHistory(Equipment $equipment, string $eventType, string $title, ?User $user, array $metadata = []): EquipmentHistory
    {
        return EquipmentHistory::create([
            'equipment_id' => $equipment->id,
            'occurred_at' => now(),
            'event_type' => $eventType,
            'title' => $title,
            'source_type' => LaboratoryEntry::class,
            'source_id' => (string) ($metadata['entry_id'] ?? $equipment->id),
            'actor_user_id' => $user?->id,
            'metadata' => $metadata ?: null,
        ]);
    }

    /**
     * Garantiza/obtiene la secuencia LAB y genera el siguiente código de forma atómica.
     */
    protected function nextNumber(): string
    {
        DocumentSequence::firstOrCreate(
            ['prefix' => 'LAB'],
            ['next_number' => 1],
        );

        return DocumentSequence::generateFor('LAB');
    }
}
