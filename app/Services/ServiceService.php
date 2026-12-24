<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceStatus;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentHistory;
use App\Models\Service;
use App\Models\ServiceAssignment;
use App\Models\ServiceEvent;
use App\Models\Specialist;
use App\Models\User;
use App\Notifications\ServiceAssignedNotification;
use App\Notifications\ServiceClosedNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de dominio de Services (Fase 4).
 * - Número OS-000001 permanente vía document_sequences (D017).
 * - Equipos afectados vía service_equipment; coherencia de propietario validada.
 * - Asignación de especialista APEND-ONLY fuente de verdad (D019).
 * - Máquina de estados validada (STATE-MACHINES.md) + events + auditoría.
 * - Sincroniza equipment_history (D018) cuando el servicio afecta equipos.
 */
class ServiceService
{
    public function __construct(private readonly AgendaService $agenda) {}

    /**
     * Alta de servicio: número OS-, equipos afectados, event + auditoría + historial.
     *
     * Alta COMPLETA (una sola operación): si se informa la fecha de programación el
     * servicio queda programado y se crea su turno en la Agenda; si además se informa
     * un especialista, se asigna. El estado inicial se deriva de los datos (pendiente /
     * programado / asignado) respetando la máquina de estados (STATE-MACHINES.md).
     *
     * @param  array<int, int>  $equipmentIds
     */
    public function create(array $data, array $equipmentIds, ?User $user, ?Specialist $specialist = null): Service
    {
        return DB::transaction(function () use ($data, $equipmentIds, $user, $specialist) {
            $number = $this->nextNumber();

            $service = Service::create($data + [
                'number' => $number,
                'status' => ServiceStatus::Pending->value,
                'requested_at' => $data['requested_at'] ?? now(),
                'created_by' => $user?->id,
            ]);

            $this->syncEquipment($service, $equipmentIds);

            $this->recordEvent($service, 'service.created', null, $service->status->value, $user, [
                'number' => $number,
                'client_id' => $service->client_id,
            ]);

            AuditLogger::log('services.create', 'services', $service, null,
                ['number' => $number, 'client_id' => $service->client_id, 'service_type' => $service->service_type],
                'Alta de servicio', request());

            $this->feedEquipmentHistory($service, 'service.registered', 'Servicio registrado', $user);

            if ($service->scheduled_date) {
                $this->schedule($service, [
                    'scheduled_date' => $service->scheduled_date,
                    'scheduled_time' => $service->scheduled_time,
                ], $user);
            }

            if ($specialist) {
                $this->assign($service, $specialist, $user);
            }

            return $service->fresh();
        });
    }

    /**
     * Actualización de datos descriptivos/técnicos (no incluye estado ni asignación,
     * que tienen operaciones dedicadas). Terminales no se actualizan.
     *
     * @param  array<int, int>|null  $equipmentIds  null = no tocar equipos
     */
    public function update(Service $service, array $data, ?array $equipmentIds = null, ?User $user = null): Service
    {
        return DB::transaction(function () use ($service, $data, $equipmentIds, $user) {
            if ($service->status->isTerminal()) {
                throw new \LogicException('No se puede modificar un servicio finalizado o cancelado.');
            }

            $old = $service->getAttributes();
            $service->fill($data);
            $service->updated_by = $user?->id;
            $service->save();

            if ($equipmentIds !== null) {
                $this->syncEquipment($service, $equipmentIds);
            }

            $this->recordEvent($service, 'service.updated', null, null, $user);

            AuditLogger::log('services.update', 'services', $service, $old,
                $service->getAttributes(), 'Modificación de servicio', request());

            return $service;
        });
    }

    /**
     * Programar (pending -> scheduled) fijando fecha/hora. AUDIT(reprogramación).
     */
    public function schedule(Service $service, array $data, ?User $user): Service
    {
        return DB::transaction(function () use ($service, $data, $user) {
            $service->load('currentAssignment');

            $from = $service->status;
            $to = ServiceStatus::Scheduled;

            if (! $from->canTransitionTo($to)) {
                throw new \LogicException("No se puede programar un servicio en estado {$from->label()}.");
            }

            $service->fill([
                'scheduled_date' => $data['scheduled_date'] ?? $service->scheduled_date,
                'scheduled_time' => $data['scheduled_time'] ?? $service->scheduled_time,
                'status' => $to->value,
            ]);
            $service->updated_by = $user?->id;
            $service->save();

            // Programar el servicio crea/actualiza su turno en la Agenda
            // (misma operación, sin duplicar): es el único camino a "programado".
            $this->syncAgendaTurno($service, $user);

            $this->recordEvent($service, 'service.scheduled', $from->value, $to->value, $user);
            AuditLogger::log('services.schedule', 'services', $service,
                ['status' => $from->value], ['status' => $to->value, 'scheduled_date' => $service->scheduled_date],
                'Programación/reprogramación de servicio', request());

            return $service;
        });
    }

    /**
     * Asignar especialista (D019): scheduled -> assigned. La asignación vive en
     * service_assignments (APEND-ONLY), nunca en services.
     */
    public function assign(Service $service, Specialist $specialist, ?User $user, ?string $reason = null): Service
    {
        return DB::transaction(function () use ($service, $specialist, $user, $reason) {
            $service->load('currentAssignment');

            if ($service->currentAssignment) {
                throw new \LogicException('El servicio ya tiene un especialista asignado; use reasignación.');
            }

            $from = $service->status;

            // El servicio debe estar al menos programado para asignar (STATE-MACHINES).
            if ($from === ServiceStatus::Pending) {
                throw new \LogicException('El servicio debe estar programado antes de asignar un especialista.');
            }

            ServiceAssignment::create([
                'service_id' => $service->id,
                'specialist_id' => $specialist->id,
                'assigned_by' => $user?->id,
                'assigned_at' => now(),
                'reason' => $reason,
            ]);

            if ($from === ServiceStatus::Scheduled) {
                $service->status = ServiceStatus::Assigned->value;
                $service->updated_by = $user?->id;
                $service->save();
            }

            $this->recordEvent($service, 'service.assigned', $from->value, $service->status->value, $user, [
                'specialist_id' => $specialist->id,
            ]);
            AuditLogger::log('services.assign', 'services', $service,
                ['status' => $from->value], ['status' => $service->status->value, 'specialist_id' => $specialist->id],
                $reason ?: 'Asignación de especialista', request());

            $this->notifyAssigned($service, $specialist);

            return $service->fresh();
        });
    }

    /**
     * Reasignar especialista (D019): cierra la asignación vigente y abre una nueva.
     */
    public function reassign(Service $service, Specialist $newSpecialist, ?User $user, ?string $reason = null): Service
    {
        return DB::transaction(function () use ($service, $newSpecialist, $user, $reason) {
            $service->load('currentAssignment');

            if (! $service->currentAssignment) {
                throw new \LogicException('No hay asignación vigente para reasignar.');
            }

            $current = $service->currentAssignment;
            $current->unassigned_at = now();
            $current->reason = $reason;
            $current->save();

            ServiceAssignment::create([
                'service_id' => $service->id,
                'specialist_id' => $newSpecialist->id,
                'assigned_by' => $user?->id,
                'assigned_at' => now(),
                'reason' => $reason,
            ]);

            $this->recordEvent($service, 'service.reassigned', $current->specialist_id, $newSpecialist->id, $user, [
                'reason' => $reason,
            ]);
            AuditLogger::log('services.reassign', 'services', $service,
                ['specialist_id' => $current->specialist_id], ['specialist_id' => $newSpecialist->id],
                $reason ?: 'Reasignación de especialista', request());

            $this->notifyAssigned($service, $newSpecialist);

            return $service->fresh();
        });
    }

    /**
     * Transiciones operativas del resto de la máquina de estados (STATE-MACHINES.md Service).
     * finished exige resumen (#96/#98); cancelled puede llevar motivo. Requiere el usuario
     * autorice la transición (permission dependiente: update/close/cancel).
     *
     * @param  array<string, mixed>  $extra  claves sobreescribibles: diagnosis, work_performed,
     *                                       time_spent_minutes, observations, final_condition,
     *                                       summary_for_history (obligatorio al cerrar)
     */
    public function changeStatus(Service $service, ServiceStatus $to, array $extra = [], ?User $user = null): Service
    {
        return DB::transaction(function () use ($service, $to, $extra, $user) {
            $from = $service->status;

            if ($from === $to) {
                return $service;
            }

            if (! $from->canTransitionTo($to)) {
                throw new \LogicException("Transición de estado inválida: {$from->value} → {$to->value}");
            }

            if ($to === ServiceStatus::Finished) {
                $summary = $extra['summary_for_history'] ?? $service->summary_for_history;
                if (! $summary) {
                    throw new \LogicException('El cierre de servicio exige un resumen para el historial (#96/#98).');
                }
                $extra['summary_for_history'] = $summary;
                $extra['finished_at'] = now();
            }

            $service->fill($extra);
            $service->status = $to->value;
            $service->updated_by = $user?->id;
            $service->save();

            $this->recordEvent($service, 'service.status_changed', $from->value, $to->value, $user);
            $action = match ($to) {
                ServiceStatus::Finished => 'services.close',
                ServiceStatus::Cancelled => 'services.cancel',
                default => 'services.update',
            };
            AuditLogger::log(
                $action, 'services', $service,
                ['status' => $from->value], ['status' => $to->value],
                $extra['observations'] ?? 'Cambio de estado del servicio', request(),
            );

            if ($to === ServiceStatus::Finished) {
                $this->feedEquipmentHistory($service, 'service.finished', 'Servicio finalizado', $user);
            }

            if ($to->isTerminal()) {
                $this->notifyClosed($service);
            }

            return $service;
        });
    }

    /**
     * Cierre a finished (services.close) exigiendo resumen.
     */
    public function close(Service $service, array $data, ?User $user): Service
    {
        return $this->changeStatus($service, ServiceStatus::Finished, $data, $user);
    }

    /**
     * Cancelación a cancelled (services.cancel).
     */
    public function cancel(Service $service, ?string $reason, ?User $user): Service
    {
        return $this->changeStatus($service, ServiceStatus::Cancelled, ['observations' => $reason], $user);
    }

    /**
     * Crea o reprograma el turno de Agenda asociado al servicio (una sola
     * programación activa por servicio, sin duplicar). La fecha/hora de
     * agendamiento real es scheduled_date + scheduled_time (hora por defecto
     * 09:00 cuando no se informa). La detección de solapamiento queda delegada
     * en AgendaService (protección técnica defensiva).
     */
    protected function syncAgendaTurno(Service $service, ?User $user): void
    {
        if (! $service->scheduled_date) {
            return;
        }

        $time = $service->scheduled_time?->format('H:i') ?? '09:00';
        $startsAt = Carbon::parse($service->scheduled_date->format('Y-m-d').' '.$time);

        $active = $service->appointments()
            ->where('status', AppointmentStatus::Scheduled->value)
            ->first();

        if ($active) {
            if (! $active->starts_at->equalTo($startsAt)) {
                $this->agenda->reschedule($active, $startsAt, null, $user);
            }

            return;
        }

        $this->agenda->schedule($service->id, $startsAt, null, $user);
    }

    /**
     * Sincroniza los equipos afectados, validando coherencia de propietario (D024):
     * un equipo con owner_client_id debe pertenecer al cliente del servicio.
     *
     * @param  array<int, int>  $equipmentIds
     */
    protected function syncEquipment(Service $service, array $equipmentIds): void
    {
        $ids = array_values(array_filter(array_map('intval', $equipmentIds)));

        if ($ids === []) {
            $service->equipment()->sync([]);

            return;
        }

        $equipment = Equipment::withTrashed()->whereIn('id', $ids)->get();

        if ($equipment->count() !== count(array_unique($ids))) {
            throw new \LogicException('Uno o más equipos seleccionados no existen.');
        }

        foreach ($equipment as $item) {
            // POST-F9 #7: coherencia de propietario con casts (int) — en PostgreSQL los
            // ids llegan como string por PDO y el !== estricto rompía la validación.
            if ($item->owner_client_id !== null && (int) $item->owner_client_id !== (int) $service->client_id) {
                throw new \LogicException("El equipo {$item->internal_code} no pertenece al cliente del servicio.");
            }
        }

        $service->equipment()->sync($equipment->pluck('id')->all());
    }

    /**
     * Registra un evento de servicio (service_events, #19).
     */
    protected function recordEvent(Service $service, string $type, ?string $from, ?string $to, ?User $user, array $data = []): ServiceEvent
    {
        return ServiceEvent::create([
            'service_id' => $service->id,
            'event_type' => $type,
            'from_value' => $from,
            'to_value' => $to,
            'user_id' => $user?->id,
            'data' => $data ?: null,
        ]);
    }

    /**
     * Alimenta equipment_history (D018) con origen OBLIGATORIO = el servicio real.
     */
    protected function feedEquipmentHistory(Service $service, string $eventType, string $title, ?User $user): Collection
    {
        $rows = [];

        foreach ($service->equipment()->pluck('equipment.id') as $equipmentId) {
            $rows[] = EquipmentHistory::create([
                'equipment_id' => $equipmentId,
                'occurred_at' => now(),
                'event_type' => $eventType,
                'title' => $title,
                'source_type' => Service::class,
                'source_id' => (string) $service->id,
                'actor_user_id' => $user?->id,
                'metadata' => ['service_number' => $service->number, 'status' => $service->status],
            ]);
        }

        return collect($rows);
    }

    /**
     * Garantiza/obtiene la secuencia OS y genera el siguiente código de forma atómica.
     */
    protected function nextNumber(): string
    {
        DocumentSequence::firstOrCreate(
            ['prefix' => 'OS'],
            ['next_number' => 1],
        );

        return DocumentSequence::generateFor('OS');
    }

    /**
     * Notifica al especialista asignado (si tiene usuario vinculado) de su asignación (#36).
     */
    protected function notifyAssigned(Service $service, Specialist $specialist): void
    {
        $recipient = $specialist->user()->where('active', true)->first();
        $recipient?->notify(new ServiceAssignedNotification($service));
    }

    /**
     * Notifica al especialista vigente del cierre/cancelación del servicio (#36).
     */
    protected function notifyClosed(Service $service): void
    {
        $assignment = $service->assignments()
            ->whereNull('unassigned_at')
            ->with('specialist.user')
            ->first();

        $recipient = $assignment?->specialist?->user;
        if ($recipient && $recipient->active) {
            $recipient->notify(new ServiceClosedNotification($service));
        }
    }
}
