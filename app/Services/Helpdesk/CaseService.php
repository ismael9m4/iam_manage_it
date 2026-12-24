<?php

namespace App\Services\Helpdesk;

use App\Models\DocumentSequence;
use App\Models\TechnicalCase;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Casos = contenedor de seguimiento que AGRUPA tickets (y, a través de ellos, sus
 * órdenes de servicio) de un mismo cliente (D097). La pertenencia vive en
 * `case_tickets`; `tickets.case_id` se mantiene sincronizado como caso principal.
 */
class CaseService
{
    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): TechnicalCase
    {
        return DB::transaction(function () use ($data, $actor) {
            DocumentSequence::firstOrCreate(['prefix' => 'CAS'], ['next_number' => 1]);

            $case = TechnicalCase::create([
                'client_id' => (int) $data['client_id'],
                'title' => trim((string) $data['title']),
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'] ?? null,
                'number' => DocumentSequence::generateFor('CAS'),
                'status' => 'open',
                'opened_by' => $actor->id,
            ]);

            $this->event($case, 'created', null, 'open', $actor);
            AuditLogger::logActor('cases.created', 'cases', $case, $actor, ['number' => $case->number]);

            return $case;
        });
    }

    public function attachTicket(TechnicalCase $case, Ticket $ticket, User $actor): void
    {
        DB::transaction(function () use ($case, $ticket, $actor) {
            $this->assertOpen($case);
            if ((int) $ticket->client_id !== (int) $case->client_id) {
                throw ValidationException::withMessages(['ticket' => 'El ticket pertenece a otro cliente.']);
            }
            if ($case->tickets()->whereKey($ticket->id)->exists()) {
                throw ValidationException::withMessages(['ticket' => 'El ticket ya está en el caso.']);
            }

            $case->tickets()->attach($ticket->id);
            if ($ticket->case_id === null) {
                Ticket::whereKey($ticket->id)->update(['case_id' => $case->id]);
            }

            $this->event($case, 'ticket_linked', null, null, $actor, $ticket->number);
            AuditLogger::logActor('cases.ticket_linked', 'cases', $case, $actor, ['ticket' => $ticket->number]);
        });
    }

    public function close(TechnicalCase $case, string $resolution, User $actor): TechnicalCase
    {
        return DB::transaction(function () use ($case, $resolution, $actor) {
            $this->assertOpen($case);

            $open = $case->tickets()->whereNotIn('status', ['closed', 'cancelled'])->pluck('number');
            if ($open->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'resolution_summary' => 'Hay tickets abiertos en el caso: '.$open->implode(', ').'.',
                ]);
            }

            $case->update([
                'status' => 'closed',
                'closed_at' => Carbon::now(),
                'resolution_summary' => $resolution,
            ]);

            $this->event($case, 'closed', 'open', 'closed', $actor, $resolution);
            AuditLogger::logActor('cases.closed', 'cases', $case, $actor, ['number' => $case->number]);

            return $case;
        });
    }

    private function assertOpen(TechnicalCase $case): void
    {
        if ($case->status === 'closed') {
            throw ValidationException::withMessages(['status' => 'El caso está cerrado: su historial no puede modificarse.']);
        }
    }

    private function event(TechnicalCase $case, string $type, ?string $from, ?string $to, User $actor, ?string $body = null): void
    {
        $case->events()->create([
            'event_type' => $type,
            'from_status' => $from,
            'to_status' => $to,
            'body' => $body,
            'user_id' => $actor->id,
            'created_at' => Carbon::now(),
        ]);
    }
}
