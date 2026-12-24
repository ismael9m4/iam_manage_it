<?php

namespace App\Services\Helpdesk;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\Service;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketEvent;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ServiceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mesa de ayuda (Fase 10). El responsable es append-only (ticket_assignments)
 * y el historial nunca se reescribe.
 */
class TicketService
{
    /** @param array<string, mixed> $data */
    public function create(array $data, ?User $actor = null, string $source = 'manual'): Ticket
    {
        return DB::transaction(function () use ($data, $actor, $source) {
            DocumentSequence::firstOrCreate(['prefix' => 'TKT'], ['next_number' => 1]);

            $ticket = Ticket::create([
                'number' => DocumentSequence::generateFor('TKT'),
                'client_id' => (int) $data['client_id'],
                'equipment_id' => ! empty($data['equipment_id']) ? (int) $data['equipment_id'] : null,
                'site_id' => ! empty($data['site_id']) ? (int) $data['site_id'] : null,
                'case_id' => ! empty($data['case_id']) ? (int) $data['case_id'] : null,
                'subject' => trim((string) $data['subject']),
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'] ?? TicketPriority::Normal->value,
                'status' => TicketStatus::New,
                'source' => $source,
                'due_at' => $data['due_at'] ?? null,
                'sla_due_at' => $data['sla_due_at'] ?? null,
                'created_by' => $actor?->id,
                'updated_by' => $actor?->id,
            ]);

            $this->event($ticket, 'created', null, TicketStatus::New->value, $actor);

            // El caso agrupa por case_tickets (D097): mantener ambas vías sincronizadas.
            if ($ticket->case_id !== null) {
                $ticket->cases()->syncWithoutDetaching([$ticket->case_id]);
            }
            AuditLogger::logActor('tickets.created', 'tickets', $ticket, $actor, [
                'number' => $ticket->number,
                'source' => $source,
            ]);

            return $ticket->load(['client', 'site', 'equipment']);
        });
    }

    public function assign(Ticket $ticket, User $responsible, ?User $actor = null, ?string $reason = null): TicketAssignment
    {
        return DB::transaction(function () use ($ticket, $responsible, $actor, $reason) {
            $this->assertMutable($ticket);

            TicketAssignment::where('ticket_id', $ticket->id)
                ->whereNull('unassigned_at')
                ->update([
                    'unassigned_at' => Carbon::now(),
                    'reason' => $reason ?: 'Reasignación',
                ]);

            $assignment = TicketAssignment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $responsible->id,
                'assigned_by' => $actor?->id ?? $responsible->id,
                'assigned_at' => Carbon::now(),
            ]);

            if ($ticket->status === TicketStatus::New || $ticket->status === TicketStatus::Triaged) {
                $this->transition($ticket, TicketStatus::Assigned, $actor, 'Asignación de responsable');
            } else {
                $this->event($ticket, 'assigned', null, $responsible->name, $actor);
            }

            AuditLogger::logActor('tickets.assigned', 'tickets', $ticket, $actor, [
                'responsible' => $responsible->name,
            ]);

            return $assignment;
        });
    }

    public function unassign(Ticket $ticket, ?User $actor = null, ?string $reason = null): void
    {
        DB::transaction(function () use ($ticket, $actor, $reason) {
            $this->assertMutable($ticket);

            TicketAssignment::where('ticket_id', $ticket->id)
                ->whereNull('unassigned_at')
                ->update(['unassigned_at' => Carbon::now(), 'reason' => $reason ?: 'Baja de responsable']);

            $this->event($ticket, 'unassigned', null, null, $actor, ['reason' => $reason]);
            AuditLogger::logActor('tickets.unassigned', 'tickets', $ticket, $actor, null, $reason);
        });
    }

    public function changeStatus(Ticket $ticket, TicketStatus $to, ?User $actor = null, ?string $note = null): Ticket
    {
        return DB::transaction(fn () => $this->transition($ticket, $to, $actor, $note));
    }

    public function addComment(Ticket $ticket, string $body, bool $internal, ?User $actor = null): void
    {
        DB::transaction(function () use ($ticket, $body, $internal, $actor) {
            $this->assertMutable($ticket);

            $ticket->comments()->create([
                'user_id' => $actor?->id,
                'body' => $body,
                'is_internal' => $internal,
            ]);

            $this->event($ticket, 'commented', null, null, $actor, ['internal' => $internal]);
            AuditLogger::logActor('tickets.commented', 'tickets', $ticket, $actor);
        });
    }

    /** Convierte el ticket en mantenimiento mediante un Service ya existente. */
    public function linkService(Ticket $ticket, Service $service, ?User $actor = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $service, $actor) {
            $this->assertMutable($ticket);

            $ticket->service_id = $service->id;
            $ticket->updated_by = $actor?->id;
            $ticket->save();

            $this->event($ticket, 'service_linked', null, $service->number, $actor);
            AuditLogger::logActor('tickets.service_linked', 'tickets', $ticket, $actor, ['service' => $service->number]);

            return $ticket;
        });
    }

    /**
     * Convierte el ticket en una orden de mantenimiento reutilizando ServiceService
     * (D096): no duplica lógica de servicios. Trazable por ticket.service_id + evento.
     */
    public function convertToService(Ticket $ticket, string $serviceType, ?User $actor, ServiceService $services): Service
    {
        return DB::transaction(function () use ($ticket, $serviceType, $actor, $services) {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            $this->assertMutable($ticket);
            if ($ticket->service_id !== null) {
                throw ValidationException::withMessages(['service_type' => 'El ticket ya está vinculado a un servicio.']);
            }

            $service = $services->create([
                'client_id' => $ticket->client_id,
                'site_id' => $ticket->site_id,
                'service_type' => $serviceType,
                'problem_description' => trim($ticket->number.' · '.$ticket->subject."\n\n".($ticket->description ?? '')),
            ], $ticket->equipment_id ? [$ticket->equipment_id] : [], $actor);

            $this->linkService($ticket, $service, $actor);

            return $service;
        });
    }

    /** Edición auditable: un ticket nunca cambia sin evento y registro en audit_logs. */
    public function update(Ticket $ticket, array $data, ?User $actor = null): Ticket
    {
        $fields = ['subject', 'description', 'priority', 'due_at', 'sla_due_at'];

        return DB::transaction(function () use ($ticket, $data, $actor, $fields) {
            $this->assertMutable($ticket);

            $before = $ticket->only($fields);
            $ticket->fill($data);
            $ticket->updated_by = $actor?->id;
            $ticket->save();
            $after = $ticket->only($fields);

            $this->event($ticket, 'updated', null, null, $actor, ['fields' => array_keys($data)]);
            AuditLogger::logActor('tickets.updated', 'tickets', $ticket, $actor, [
                'before' => $before,
                'after' => $after,
            ]);

            return $ticket;
        });
    }

    /** Alcance D019-style: el técnico sólo ve sus tickets asignados. */
    public function visibleQuery(User $user): Builder
    {
        $query = Ticket::query()->with(['client', 'site', 'equipment', 'currentAssignment.user']);

        if ($user->isTechnician()) {
            $query->whereHas('assignments', fn (Builder $q) => $q
                ->whereNull('unassigned_at')
                ->where('user_id', $user->id));
        }

        return $query;
    }

    public function assertEquipmentMatchesClient(?Equipment $equipment, int $clientId): void
    {
        if ($equipment && $equipment->owner_client_id !== null && (int) $equipment->owner_client_id !== $clientId) {
            throw ValidationException::withMessages([
                'equipment_id' => 'El equipo seleccionado no pertenece al cliente del ticket.',
            ]);
        }
    }

    public function assertSiteMatchesClient(?Site $site, int $clientId): void
    {
        if ($site && $site->client_id !== null && (int) $site->client_id !== $clientId) {
            throw ValidationException::withMessages([
                'site_id' => 'La sede seleccionada no pertenece al cliente del ticket.',
            ]);
        }
    }

    /**
     * Un ticket cerrado o cancelado no puede reescribir su historia (D091):
     * sin ediciones, comentarios, asignaciones ni vínculos nuevos.
     */
    private function assertMutable(Ticket $ticket): void
    {
        if ($ticket->status->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => 'El ticket está cerrado o cancelado: su historial no puede modificarse.',
            ]);
        }
    }

    private function transition(Ticket $ticket, TicketStatus $to, ?User $actor, ?string $note): Ticket
    {
        $from = $ticket->status;

        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => "Transición inválida: {$from->label()} -> {$to->label()}.",
            ]);
        }

        $ticket->status = $to;
        if ($to === TicketStatus::Closed || $to === TicketStatus::Cancelled) {
            $ticket->closed_at = Carbon::now();
        }
        $ticket->updated_by = $actor?->id;
        $ticket->save();

        $this->event($ticket, 'status_changed', $from->value, $to->value, $actor, $note ? ['note' => $note] : null);
        AuditLogger::logActor('tickets.status_changed', 'tickets', $ticket, $actor, [
            'from' => $from->value,
            'to' => $to->value,
        ], $note);

        return $ticket;
    }

    /** @param array<string, mixed>|null $data */
    private function event(Ticket $ticket, string $type, ?string $from, ?string $to, ?User $actor, ?array $data = null): TicketEvent
    {
        return $ticket->events()->create([
            'event_type' => $type,
            'from_value' => $from,
            'to_value' => $to,
            'user_id' => $actor?->id,
            'data' => $data,
            'created_at' => Carbon::now(),
        ]);
    }
}
