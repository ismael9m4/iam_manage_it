<?php

namespace App\Services;

use App\Enums\AttributeDataType;
use App\Enums\EquipmentStatus;
use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentAttributeDefinition;
use App\Models\EquipmentAttributeValue;
use App\Models\EquipmentHistory;
use App\Models\EquipmentType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de dominio de Equipment (BLOQUE 2–8).
 * - Código interno EQ- permanente (D017), vía document_sequences con FOR UPDATE.
 * - QR 1—1 (D007): token opaco, identidad de equipo nunca cambia; rotación auditable.
 * - Historial de lectura (D018) con origen obligatorio; APPEND-ONLY.
 * - Cambio de estado validado por máquina (STATE-MACHINES.md) + auditoría + historial.
 */
class EquipmentService
{
    public function __construct(private readonly EquipmentQrService $qrService) {}

    /**
     * Alta de equipo: garantiza secuencia EQ, código único, QR y historial/auditoría.
     */
    public function create(EquipmentType $type, array $data, array $attributes = [], ?User $user = null): Equipment
    {
        return DB::transaction(function () use ($type, $data, $attributes, $user) {
            $internalCode = $this->nextInternalCode();

            $equipment = Equipment::create($data + [
                'equipment_type_id' => $type->id,
                'internal_code' => $internalCode,
                'status' => $data['status'] ?? EquipmentStatus::Active->value,
            ]);

            // Atributos dinámicos tipados (equipment_attribute_values).
            $this->syncAttributes($equipment, $attributes);

            // QR 1—1.
            $this->qrService->ensure($equipment);

            $this->recordHistory($equipment, 'equipment.registered', 'Equipo registrado', $user, [
                'previous' => null,
                'new' => $equipment->getAttributes(),
            ]);

            AuditLogger::logCreated($equipment, request());
            AuditLogger::log('equipment.registered', 'equipment', $equipment, null,
                ['internal_code' => $internalCode, 'equipment_type_id' => $type->id], 'Alta de equipo', request());

            return $equipment;
        });
    }

    /**
     * Actualización de datos técnicos/descriptivos (no incluye estado/ubicación/propietario,
     * que tienen operaciones dedicadas con historial específico).
     */
    public function update(Equipment $equipment, array $data, array $attributes = [], ?User $user = null): Equipment
    {
        return DB::transaction(function () use ($equipment, $data, $attributes, $user) {
            $old = $equipment->only([
                'equipment_type_id', 'category', 'brand', 'model', 'serial_number',
                'year', 'acquired_at', 'condition', 'notes', 'current_affiliation_id',
            ]);

            $equipment->fill($data)->save();
            $this->syncAttributes($equipment, $attributes);

            $this->recordHistory($equipment, 'equipment.updated', 'Datos del equipo modificados', $user, [
                'previous' => $old,
                'new' => $equipment->only(array_keys($old)),
            ]);

            AuditLogger::log(
                'equipment.updated', 'equipment', $equipment,
                $old, $equipment->getAttributes(), 'Modificación de datos del equipo', request(),
            );

            return $equipment;
        });
    }

    /**
     * Cambio de estado según STATE-MACHINES.md. Realiza transición + historial + auditoría.
     * La autorización (equipment.update / equipment.retire) la exige el controller/policy.
     */
    public function changeStatus(Equipment $equipment, EquipmentStatus $to, ?string $reason = null, ?User $user = null): Equipment
    {
        return DB::transaction(function () use ($equipment, $to, $reason, $user) {
            $from = $equipment->status ?? EquipmentStatus::Active;

            if ($from === $to) {
                return $equipment;
            }

            if (! $from->canTransitionTo($to)) {
                throw new \LogicException("Transición de estado inválida: {$from->value} → {$to->value}");
            }

            // STATE-MACHINES.md: entrar a estado terminal (retired|sold|lost) o REVERTIR desde uno
            // requiere motivo (operación de retiro administrativa, equipada con permission retire).
            if (($from->isTerminal() || $to->isTerminal()) && ! $reason) {
                throw new \LogicException('El retiro/baja terminal o su reversión requiere un motivo.');
            }

            $old = $equipment->getAttributes();
            $equipment->update(['status' => $to->value]);

            $this->recordHistory($equipment, 'equipment.status_changed', 'Cambio de estado: '.$from->label().' → '.$to->label(), $user, [
                'from_status' => $from->value,
                'to_status' => $to->value,
                'reason' => $reason,
            ]);

            AuditLogger::log(
                'equipment.status_changed', 'equipment', $equipment,
                ['status' => $old['status']], ['status' => $to->value], $reason ?: 'Cambio de estado', request(),
            );

            return $equipment;
        });
    }

    /**
     * Cambio de ubicación descriptiva (D020) con trazabilidad en historial.
     */
    public function changeLocation(Equipment $equipment, ?string $location, ?string $reason = null, ?User $user = null): Equipment
    {
        return DB::transaction(function () use ($equipment, $location, $reason, $user) {
            $old = $equipment->location_description;

            if ($old === $location) {
                return $equipment;
            }

            $equipment->update(['location_description' => $location]);

            $this->recordHistory($equipment, 'equipment.location_changed', 'Cambio de ubicación', $user, [
                'from_location' => $old,
                'to_location' => $location,
                'reason' => $reason,
            ]);

            AuditLogger::log(
                'equipment.location_changed', 'equipment', $equipment,
                ['location_description' => $old], ['location_description' => $location], $reason ?: 'Cambio de ubicación', request(),
            );

            return $equipment;
        });
    }

    /**
     * Transferencia de propietario (cliente). Dimensiones separadas (D024): no toca ubicación ni afiliación.
     */
    public function transferOwnership(Equipment $equipment, ?Client $client, ?string $reason = null, ?User $user = null): Equipment
    {
        return DB::transaction(function () use ($equipment, $client, $reason, $user) {
            $old = $equipment->owner_client_id;

            if ($old === $client?->id) {
                return $equipment;
            }

            $equipment->update(['owner_client_id' => $client?->id]);

            $this->recordHistory($equipment, 'equipment.owner_changed', $client ? 'Transferencia de propietario' : 'Baja de propietario', $user, [
                'from_client_id' => $old,
                'to_client_id' => $client?->id,
                'reason' => $reason,
            ]);

            AuditLogger::log(
                'equipment.owner_changed', 'equipment', $equipment,
                ['owner_client_id' => $old], ['owner_client_id' => $client?->id], $reason ?: 'Cambio de propietario', request(),
            );

            return $equipment;
        });
    }

    /**
     * Baja lógica (soft delete) con historial y auditoría. No elimina la identidad ni el QR.
     */
    public function remove(Equipment $equipment, ?string $reason = null, ?User $user = null): void
    {
        DB::transaction(function () use ($equipment, $reason, $user) {
            $this->recordHistory($equipment, 'equipment.deleted', 'Equipo retirado de circulación', $user, [
                'reason' => $reason,
            ]);

            AuditLogger::log('equipment.deleted', 'equipment', $equipment, $equipment->getAttributes(), null,
                $reason ?: 'Baja de equipo', request());

            $equipment->delete();
        });
    }

    /**
     * Restauración (soft delete revertido) con historial y auditoría.
     */
    public function restore(Equipment $equipment, ?User $user = null): void
    {
        DB::transaction(function () use ($equipment, $user) {
            $equipment->restore();

            $this->recordHistory($equipment, 'equipment.restored', 'Equipo restaurado', $user);

            AuditLogger::log('equipment.restored', 'equipment', $equipment, null,
                ['id' => $equipment->id], 'Restauración de equipo', request());
        });
    }

    /**
     * Persiste/actualiza atributos dinámicos tipados (UNIQUE(equipment_id, definition_id)).
     *
     * @param  array<int, mixed>  $attributes  mapa definition_id => valor
     */
    public function syncAttributes(Equipment $equipment, array $attributes): void
    {
        EquipmentAttributeValue::where('equipment_id', $equipment->id)->delete();

        foreach ($attributes as $definitionId => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            EquipmentAttributeValue::create([
                'equipment_id' => $equipment->id,
                'definition_id' => (int) $definitionId,
                ...$this->typedColumns((int) $definitionId, $value),
            ]);
        }
    }

    /**
     * Ubica el valor en la columna tipada según data_type de la definición.
     */
    protected function typedColumns(int $definitionId, mixed $value): array
    {
        $definition = EquipmentAttributeDefinition::with('options')->find($definitionId);

        if (! $definition) {
            throw new \InvalidArgumentException("Definición de atributo {$definitionId} inexistente.");
        }

        return match ($definition->data_type) {
            AttributeDataType::Integer => ['value_decimal' => (float) $value],
            AttributeDataType::Decimal => ['value_decimal' => (float) $value],
            AttributeDataType::Date => ['value_date' => $value],
            AttributeDataType::Boolean => ['value_boolean' => (bool) $value],
            default => ['value_text' => (string) $value],
        };
    }

    /**
     * Registra una fila de historial con origen obligatorio (D018).
     */
    protected function recordHistory(Equipment $equipment, string $eventType, string $title, ?User $user, array $metadata = []): EquipmentHistory
    {
        return EquipmentHistory::create([
            'equipment_id' => $equipment->id,
            'occurred_at' => now(),
            'event_type' => $eventType,
            'title' => $title,
            'source_type' => Equipment::class,
            'source_id' => (string) $equipment->id,
            'actor_user_id' => $user?->id,
            'metadata' => $metadata ?: null,
        ]);
    }

    /**
     * Garantiza/obtiene la secuencia EQ y genera el siguiente código de forma atómica.
     * Idempotente: la fila de secuencia se crea si falta (entorno de pruebas sin seeders).
     */
    protected function nextInternalCode(): string
    {
        DocumentSequence::firstOrCreate(
            ['prefix' => 'EQ'],
            ['next_number' => 1],
        );

        return DocumentSequence::generateFor('EQ');
    }
}
