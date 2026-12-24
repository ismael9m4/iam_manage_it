<?php

namespace App\Services;

use App\Enums\BudgetItemKind;
use App\Enums\BudgetStatus;
use App\Enums\ServiceStatus;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\BudgetStatusHistory;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentHistory;
use App\Models\LaboratoryEntry;
use App\Models\Service;
use App\Models\ServiceEvent;
use App\Models\Setting;
use App\Models\SparePart;
use App\Models\User;
use App\Notifications\BudgetDecidedNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de dominio de Budgets (Fase 6 + POST-F9 UI/Budgets).
 * - Genérico: NO exige cliente (cliente registrado `client_id` o texto libre `client_name`).
 * - Número PRE-000001 permanente vía document_sequences (D017), nunca escrito por el usuario.
 * - Items SNAPSHOT inmutables (#27/#29); line_total calculado al guardar, jamás retroactivo.
 * - Máquina de estados validada (STATE-MACHINES.md Budget) + historial + auditoría (D016).
 * - Conversión controlada (#29): crea Service sin mutar el presupuesto original.
 * - Expiración por scheduler (D010).
 */
class BudgetService
{
    /**
     * Alta de presupuesto en borrador: número PRE-, items snapshot, historial + auditoría.
     *
     * @param  array<int, array{kind:string, spare_part_id?:int|null, equipment_id?:int|null,
     *                          description?:string, quantity:int, unit_price:float,
     *                          discount_pct?:float, currency?:string|null, scheduled_date?:string|null,
     *                          duration_minutes?:int|null}>  $items
     */
    public function create(array $data, array $items, ?User $user): Budget
    {
        return DB::transaction(function () use ($data, $items, $user) {
            $data = $this->normalizeRecipient($data);

            $this->validateAssociations($data);

            $number = $this->nextNumber();

            $budget = Budget::create($data + [
                'number' => $number,
                'status' => BudgetStatus::Draft->value,
                'currency' => $data['currency'] ?? Setting::get('app.currency'),
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'subtotal' => 0,
                'discount_total' => 0,
                'tax_amount' => 0,
                'total' => 0,
                'created_by' => $user?->id,
            ]);

            $this->syncItems($budget, $items);
            $this->recalculateTotals($budget);
            $budget->save();

            $this->recordStatusHistory($budget, BudgetStatus::Draft, BudgetStatus::Draft, $user,
                'Presupuesto creado');

            AuditLogger::log('budgets.create', 'budgets', $budget, null,
                ['number' => $number, 'client_id' => $budget->client_id, 'status' => $budget->status,
                    'total' => $budget->total],
                'Alta de presupuesto', request());

            return $budget->refresh();
        });
    }

    /**
     * Actualización de datos descriptivos e items SOLO en borrador. Enviado o superior:
     * items y valores congelados (#29).
     *
     * `items` vacío significa "no se envía el listado": los ítems vigentes se conservan
     * (actualización parcial de datos), en lugar de exigir el listado completo siempre.
     *
     * @param  array<int, array{kind:string, ...}>  $items
     */
    public function update(Budget $budget, array $data, array $items, ?User $user): Budget
    {
        return DB::transaction(function () use ($budget, $data, $items, $user) {
            $this->guardEditable($budget);

            $data = $this->normalizeRecipient($data, $budget);

            $this->validateAssociations($data);

            $old = $budget->getAttributes();
            $budget->fill($data);
            $budget->updated_by = $user?->id;
            $budget->save();

            if ($items !== []) {
                $this->syncItems($budget, $items);
            }

            $this->recalculateTotals($budget);
            $budget->save();

            AuditLogger::log('budgets.update', 'budgets', $budget, $old,
                $budget->getAttributes(), 'Modificación de presupuesto', request());

            return $budget->refresh();
        });
    }

    /**
     * Enviar (draft -> sent, budgets.send AUDIT). Congela items y valores (#29).
     */
    public function send(Budget $budget, ?User $user): Budget
    {
        return DB::transaction(function () use ($budget, $user) {
            $this->transition($budget, BudgetStatus::Sent, $user, 'budgets.send');
            $budget->updated_by = $user?->id;
            $budget->save();

            return $budget->refresh();
        });
    }

    /**
     * Aprobación (sent -> approved, budgets.approve AUDIT). NO modifica el original (#29).
     */
    public function approve(Budget $budget, ?User $user): Budget
    {
        return DB::transaction(function () use ($budget, $user) {
            $this->transition($budget, BudgetStatus::Approved, $user, 'budgets.approve');

            $budget->approved_by = $user?->id;
            $budget->approved_at = now();
            $budget->updated_by = $user?->id;
            $budget->save();

            $this->notifyDecided($budget, 'aprobado');

            return $budget->refresh();
        });
    }

    /**
     * Rechazo (sent -> rejected, budgets.reject AUDIT). Motivo opcional (STATE-MACHINES
     * no lo exige para budgets; la UX lo ofrece y se registra si llega).
     */
    public function reject(Budget $budget, ?string $reason, ?User $user): Budget
    {
        return DB::transaction(function () use ($budget, $reason, $user) {
            $this->transition($budget, BudgetStatus::Rejected, $user, 'budgets.reject', $reason);
            $budget->updated_by = $user?->id;
            $budget->save();

            $this->notifyDecided($budget, 'rechazado');

            return $budget->refresh();
        });
    }

    /**
     * Expiración (sent -> expired) SOLO por scheduler (D010): actor sistema, AUDIT.
     * Idempotente: budgets no sent (o ya terminales) se ignoran.
     */
    public function expire(Budget $budget, ?User $user = null): Budget
    {
        return DB::transaction(function () use ($budget, $user) {
            if ($budget->status !== BudgetStatus::Sent) {
                return $budget;
            }

            $this->transition($budget, BudgetStatus::Expired, $user, 'budgets.expire',
                'Presupuesto vencido (valid_until)');
            $budget->updated_by = null;
            $budget->save();

            return $budget->refresh();
        });
    }

    /**
     * Conversión controlada (#29): approved -> converted (budgets.convert AUDIT). Crea un
     * Service (OS-) vinculado al cliente/equipo del presupuesto sin mutar el original salvo
     * converted_service_id. La relación formal repuestos→servicio no tiene entidad documentada:
     * los códigos del snapshot se registran en service_events.data (traza #29.1, pendiente humana).
     */
    public function convert(Budget $budget, ?User $user): Budget
    {
        return DB::transaction(function () use ($budget, $user) {
            if ($budget->status !== BudgetStatus::Approved) {
                throw new \LogicException('Solo los presupuestos aprobados pueden convertirse en servicio.');
            }

            if ($budget->converted_service_id) {
                throw new \LogicException('El presupuesto ya fue convertido en un servicio.');
            }

            if (! $budget->client_id) {
                throw new \LogicException(
                    'Un presupuesto sin cliente registrado no puede convertirse en servicio: '
                    .'asigne el cliente al presupuesto primero.',
                );
            }

            $this->transition($budget, BudgetStatus::Converted, $user, 'budgets.convert',
                'Conversión a servicio');

            $service = $this->createServiceFromBudget($budget, $user);

            $budget->converted_service_id = $service->id;
            $budget->updated_by = $user?->id;
            $budget->save();

            AuditLogger::log('services.create', 'services', $service, null,
                ['number' => $service->number, 'client_id' => $service->client_id,
                    'origin_budget' => $budget->number],
                'Servicio creado por conversión de presupuesto', request());

            $this->notifyDecided($budget, 'convertido en servicio');

            return $budget->refresh();
        });
    }

    /**
     * Borrado SOLO en borrador (budgets.delete). Destruye items e historial propios.
     */
    public function delete(Budget $budget, ?User $user): void
    {
        DB::transaction(function () use ($budget) {
            $this->guardEditable($budget);

            $before = $budget->getAttributes();

            $budget->items()->delete();
            $budget->statusHistory()->delete();
            $budget->delete();

            AuditLogger::log('budgets.delete', 'budgets', $budget, $before, null,
                'Baja de presupuesto (borrador)', request());
        });
    }

    /**
     * Reemplaza los items del presupuesto calculando el line_total SNAPSHOT de cada uno.
     * Construye la descripción desde el repuesto si el item es spare_part (#28 snapshot).
     * Conceptos genéricos (POST-F9 #1): cada línea acepta equipo asociado opcional
     * (perteneciente al cliente del presupuesto), moneda propia opcional (NULL = hereda la
     * cabecera) y fecha/duración opcionales según el concepto del item.
     *
     * @param  array<int, array{kind:string, spare_part_id?:int|null, equipment_id?:int|null,
     *                          description?:string, quantity:int, unit_price:float,
     *                          discount_pct?:float, currency?:string|null, scheduled_date?:string|null,
     *                          duration_minutes?:int|null}>  $lines
     */
    protected function syncItems(Budget $budget, array $lines): void
    {
        if ($lines === []) {
            throw new \LogicException('El presupuesto debe incluir al menos un item.');
        }

        $spareIds = [];
        $equipmentIds = [];
        foreach ($lines as $line) {
            $kind = BudgetItemKind::tryFrom((string) ($line['kind'] ?? ''));
            if (! $kind) {
                throw new \LogicException('Tipo de item inválido para el presupuesto.');
            }
            if ((int) ($line['quantity'] ?? 0) < 1) {
                throw new \LogicException('La cantidad de cada item debe ser mayor a cero.');
            }
            if ((int) ($line['duration_minutes'] ?? 0) < 0) {
                throw new \LogicException('La duración de cada item no puede ser negativa.');
            }
            if ($kind === BudgetItemKind::SparePart) {
                $spareIds[] = (int) ($line['spare_part_id'] ?? 0);
            }
            if (! empty($line['equipment_id'])) {
                $equipmentIds[] = (int) $line['equipment_id'];
            }
        }

        $spares = [];
        if ($spareIds !== []) {
            $spares = SparePart::whereIn('id', array_unique($spareIds))->get()->keyBy('id');
            foreach (array_unique($spareIds) as $spareId) {
                if (! $spares->has($spareId)) {
                    throw new \LogicException('Uno o más repuestos seleccionados no existen.');
                }
            }
        }

        $equipmentMap = [];
        if ($equipmentIds !== []) {
            $equipmentMap = Equipment::withTrashed()->whereIn('id', array_unique($equipmentIds))->get()->keyBy('id');
            foreach (array_unique($equipmentIds) as $equipmentId) {
                if (! $equipmentMap->has($equipmentId)) {
                    throw new \LogicException('Uno o más equipos seleccionados no existen.');
                }
            }
        }

        $budget->items()->delete();

        foreach ($lines as $line) {
            $kind = BudgetItemKind::from((string) $line['kind']);
            $sparePartId = null;
            $description = trim((string) ($line['description'] ?? ''));

            if ($kind === BudgetItemKind::SparePart) {
                $spareId = (int) $line['spare_part_id'];
                $sparePartId = $spareId;
                if ($description === '') {
                    $description = $spares->get($spareId)->name;
                }
            }

            if ($description === '') {
                throw new \LogicException('Cada item necesita una descripción.');
            }

            $equipmentId = null;
            if (! empty($line['equipment_id'])) {
                $equipmentId = (int) $line['equipment_id'];
                $equipment = $equipmentMap->get($equipmentId);
                if ($budget->client_id && $equipment->owner_client_id !== null && (int) $equipment->owner_client_id !== (int) $budget->client_id) {
                    throw new \LogicException("El equipo {$equipment->internal_code} del item no pertenece al cliente del presupuesto.");
                }
            }

            $unitPrice = round((float) ($line['unit_price'] ?? 0), 2);
            $discountPct = round((float) ($line['discount_pct'] ?? 0), 2);
            if ($unitPrice < 0 || $discountPct < 0 || $discountPct > 100) {
                throw new \LogicException('Precio o descuento de item inválido.');
            }
            $quantity = (int) ($line['quantity'] ?? 1);
            $durationMinutes = isset($line['duration_minutes']) && $line['duration_minutes'] !== '' && $line['duration_minutes'] !== null
                ? max(0, (int) $line['duration_minutes'])
                : null;
            $currency = isset($line['currency']) && $line['currency'] !== '' && $line['currency'] !== null
                ? trim((string) $line['currency'])
                : null;
            $scheduledDate = isset($line['scheduled_date']) && $line['scheduled_date'] !== '' && $line['scheduled_date'] !== null
                ? Carbon::parse($line['scheduled_date'])->toDateString()
                : null;

            BudgetItem::create([
                'budget_id' => $budget->id,
                'kind' => $kind->value,
                'spare_part_id' => $sparePartId,
                'equipment_id' => $equipmentId,
                'description' => $description,
                'currency' => $currency,
                'scheduled_date' => $scheduledDate,
                'duration_minutes' => $durationMinutes,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_pct' => $discountPct,
                'line_total' => round($unitPrice * $quantity * (1 - $discountPct / 100), 2),
            ]);
        }
    }

    /**
     * Totaliza el presupuesto desde los snapshots vigentes. Redondeo estándar a 2 decimales
     * (interpretación V1; reglas fiscales de redondeo pendientes humanas, DECISIONS P1/P5).
     *
     * subtotal = Σ line_total
     * tax_amount = round((subtotal - discount_total) * tax_rate / 100, 2) si tax_rate presente
     * total = subtotal - discount_total + tax_amount
     */
    protected function recalculateTotals(Budget $budget): void
    {
        $subtotal = round($budget->items->sum(fn (BudgetItem $item) => (float) $item->line_total), 2);
        $discount = round((float) $budget->discount_total, 2);

        if ($discount > $subtotal) {
            throw new \LogicException('El descuento no puede superar el subtotal del presupuesto.');
        }

        $taxRate = $budget->tax_rate === null ? null : (float) $budget->tax_rate;
        $taxAmount = $taxRate === null ? 0.0 : round(($subtotal - $discount) * $taxRate / 100, 2);

        $budget->subtotal = $subtotal;
        $budget->discount_total = $discount;
        $budget->tax_amount = $taxAmount;
        $budget->total = round($subtotal - $discount + $taxAmount, 2);
    }

    /**
     * Transición validada según STATE-MACHINES.md Budget: historial append-only (D016) +
     * auditoría con el permiso exacto de la transición.
     */
    protected function transition(Budget $budget, BudgetStatus $to, ?User $user, string $action, ?string $reason = null): void
    {
        $from = $budget->status;

        if ($from === $to) {
            return;
        }

        if (! $from->canTransitionTo($to)) {
            throw new \LogicException("Transición de estado inválida: {$from->value} → {$to->value}");
        }

        $budget->status = $to->value;

        $this->recordStatusHistory($budget, $from, $to, $user, $reason);

        AuditLogger::log(
            $action, 'budgets', $budget,
            ['status' => $from->value], ['status' => $to->value],
            $reason ?? 'Cambio de estado del presupuesto', request(),
        );
    }

    /**
     * Crea el Service (OS-) a partir del presupuesto aprobado (#29). Trabajo autorizado =
     * descripción del presupuesto; equipo afectado si el presupuesto lo referencia (D018).
     */
    protected function createServiceFromBudget(Budget $budget, ?User $user): Service
    {
        $service = Service::create([
            'number' => $this->nextServiceNumber(),
            'client_id' => $budget->client_id,
            'service_type' => 'corrective',
            'priority' => 'normal',
            'status' => ServiceStatus::Pending->value,
            'requested_at' => now(),
            'problem_description' => $this->problemFromBudget($budget),
            'created_by' => $user?->id,
        ]);

        if ($budget->equipment_id) {
            $equipment = Equipment::withTrashed()->find($budget->equipment_id);
            if ($equipment) {
                $service->equipment()->attach($equipment->id);
                EquipmentHistory::create([
                    'equipment_id' => $equipment->id,
                    'occurred_at' => now(),
                    'event_type' => 'service.registered',
                    'title' => 'Servicio registrado por conversión de presupuesto',
                    'source_type' => Service::class,
                    'source_id' => (string) $service->id,
                    'actor_user_id' => $user?->id,
                    'metadata' => ['service_number' => $service->number, 'budget_number' => $budget->number],
                ]);
            }
        }

        // Equipos asociados en los items (POST-F9 #1): afectan al servicio sin duplicar equipos.
        $attached = $budget->equipment_id ? [$budget->equipment_id] : [];
        foreach ($budget->items as $item) {
            if (! $item->equipment_id || in_array($item->equipment_id, $attached, true)) {
                continue;
            }
            $equipment = Equipment::withTrashed()->find($item->equipment_id);
            if (! $equipment) {
                continue;
            }
            $attached[] = $item->equipment_id;
            $service->equipment()->attach($equipment->id);
            EquipmentHistory::create([
                'equipment_id' => $equipment->id,
                'occurred_at' => now(),
                'event_type' => 'service.registered',
                'title' => 'Equipo del item convertido en servicio',
                'source_type' => Service::class,
                'source_id' => (string) $service->id,
                'actor_user_id' => $user?->id,
                'metadata' => ['service_number' => $service->number, 'budget_number' => $budget->number, 'item_id' => $item->id],
            ]);
        }

        // Traza del origen (#29.1): repuestos del snapshot y presupuesto convertido.
        ServiceEvent::create([
            'service_id' => $service->id,
            'event_type' => 'service.created',
            'from_value' => null,
            'to_value' => $service->status->value,
            'user_id' => $user?->id,
            'data' => [
                'origin' => 'budget.convert',
                'budget_number' => $budget->number,
                'budget_ulid' => $budget->ulid,
                'budget_total' => $budget->total,
                'spare_parts' => $budget->items
                    ->where('kind', BudgetItemKind::SparePart->value)
                    ->map(fn (BudgetItem $item) => ['spare_part_id' => $item->spare_part_id, 'description' => $item->description])
                    ->values(),
            ],
        ]);

        return $service;
    }

    /**
     * Descripción del trabajo autorizado a partir del presupuesto (#29.2).
     */
    protected function problemFromBudget(Budget $budget): string
    {
        $text = 'Convertido del presupuesto '.$budget->number;

        if ($budget->notes) {
            $text .= ' — '.$budget->notes;
        }

        return $text;
    }

    protected function guardEditable(Budget $budget): void
    {
        if (! $budget->isEditable()) {
            throw new \LogicException('Solo los presupuestos en borrador pueden modificarse o eliminarse (#29).');
        }
    }

    /**
     * Destinatario del presupuesto (D066): `client_id` (cliente registrado) y `client_name`
     * (texto libre) son ALTERNATIVAS excluyentes.
     * - Con cliente seleccionado, el texto libre se descarta (evita destinatarios ambiguos).
     * - Sin cliente, se conserva el texto libre; nunca se inventa una relación con clients.
     * - Sin ninguno: presupuesto genérico sin destinatario → error de negocio visible.
     */
    protected function normalizeRecipient(array $data, ?Budget $budget = null): array
    {
        $clientId = isset($data['client_id']) ? (int) $data['client_id'] : null;
        $clientId = $clientId ?: null;

        $hasClientKey = array_key_exists('client_id', $data);
        $hasNameKey = array_key_exists('client_name', $data);

        if ($hasClientKey && ! $clientId) {
            // Formulario enviado sin selección: se interpreta como "sin cliente registrado".
            $data['client_id'] = null;
            $clientId = null;
        }

        if (! $hasClientKey && ! $hasNameKey && $budget) {
            // Edición parcial: conserva el destinatario ya capturado.
            $clientId = $budget->client_id;
            $hasNameKey = true;
            $data['client_name'] = $budget->client_name;
        }

        if ($clientId) {
            $data['client_id'] = $clientId;
            $data['client_name'] = null;

            return $data;
        }

        $data['client_id'] = null;

        $freeText = $hasNameKey ? trim((string) ($data['client_name'] ?? '')) : '';
        $data['client_name'] = $freeText !== '' ? $freeText : null;

        if ($data['client_name'] === null) {
            throw new \LogicException('Seleccione un cliente existente o escriba el destinatario en texto libre.');
        }

        return $data;
    }

    /**
     * Coherencia de asociaciones (D024): equipo/servicio/ingreso deben pertenecer al mismo
     * cliente que el presupuesto. Con destinatario en texto libre NO hay cliente contra el que
     * comparar: la comprobación solo aplica cuando el presupuesto tiene cliente registrado.
     */
    protected function validateAssociations(array $data): void
    {
        $clientId = isset($data['client_id']) ? (int) $data['client_id'] : 0;

        if ($data['equipment_id'] ?? null) {
            $equipment = Equipment::withTrashed()->find((int) $data['equipment_id']);
            if ($equipment && $clientId && $equipment->owner_client_id !== null && (int) $equipment->owner_client_id !== $clientId) {
                throw new \LogicException("El equipo {$equipment->internal_code} no pertenece al cliente del presupuesto.");
            }
        }

        if ($data['service_id'] ?? null) {
            $service = Service::withTrashed()->find((int) $data['service_id']);
            if ($service && $clientId && (int) $service->client_id !== $clientId) {
                throw new \LogicException("El servicio {$service->number} no pertenece al cliente del presupuesto.");
            }
        }

        if ($data['laboratory_entry_id'] ?? null) {
            $entry = LaboratoryEntry::withTrashed()->find((int) $data['laboratory_entry_id']);
            if ($entry && $clientId && (int) $entry->client_id !== $clientId) {
                throw new \LogicException('El ingreso de laboratorio no pertenece al cliente del presupuesto.');
            }
        }
    }

    protected function recordStatusHistory(Budget $budget, BudgetStatus $from, BudgetStatus $to, ?User $user, ?string $reason = null): BudgetStatusHistory
    {
        return BudgetStatusHistory::create([
            'budget_id' => $budget->id,
            'from_status' => $from->value,
            'to_status' => $to->value,
            'reason' => $reason,
            'user_id' => $user?->id,
        ]);
    }

    /**
     * Garantiza/obtiene la secuencia PRE y genera el siguiente código de forma atómica.
     */
    protected function nextNumber(): string
    {
        DocumentSequence::firstOrCreate(
            ['prefix' => 'PRE'],
            ['next_number' => 1],
        );

        return DocumentSequence::generateFor('PRE');
    }

    /**
     * Garantiza/obtiene la secuencia OS y genera el siguiente código de forma atómica.
     */
    protected function nextServiceNumber(): string
    {
        DocumentSequence::firstOrCreate(
            ['prefix' => 'OS'],
            ['next_number' => 1],
        );

        return DocumentSequence::generateFor('OS');
    }

    /**
     * Notifica al creador del presupuesto la resolución de la decisión (#36).
     */
    protected function notifyDecided(Budget $budget, string $decision): void
    {
        if (! $budget->created_by) {
            return;
        }

        $recipient = User::find($budget->created_by);
        if (! $recipient || ! $recipient->active) {
            return;
        }

        $recipient->notify(new BudgetDecidedNotification(
            $budget->number,
            $decision,
            // Destinatario genérico: cliente registrado o texto libre (D066).
            $budget->clientLabel(),
            route('budgets.show', $budget),
        ));
    }
}
