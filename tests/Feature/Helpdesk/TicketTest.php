<?php

namespace Tests\Feature\Helpdesk;

use App\Enums\ServiceType;
use App\Enums\TicketStatus;
use App\Models\Module;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketEvent;
use App\Models\User;
use App\Services\Helpdesk\TicketService;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Feature\Phase10\Phase10TestCase;

/**
 * Mesa de ayuda: alta, asignación append-only, transiciones, comentarios,
 * historial inmutable, permisos, módulo apagado y anti-IDOR por ULID.
 */
class TicketTest extends Phase10TestCase
{
    /** @return array<int, string> */
    private function all(): array
    {
        return [
            'tickets.view', 'tickets.create', 'tickets.update', 'tickets.delete',
            'tickets.assign', 'tickets.close', 'tickets.cancel',
        ];
    }

    private function newTicket(?User $actor = null, string $subject = 'Impresora no imprime'): Ticket
    {
        return app(TicketService::class)->create([
            'client_id' => $this->client()->id,
            'subject' => $subject,
        ], $actor ?? $this->userWith($this->all()));
    }

    private function toResolved(Ticket $ticket, User $actor): Ticket
    {
        $service = app(TicketService::class);
        foreach ([TicketStatus::Assigned, TicketStatus::InProgress, TicketStatus::Resolved] as $status) {
            $service->changeStatus($ticket, $status, $actor);
        }

        return $ticket->fresh();
    }

    public function test_creates_ticket_with_readable_code_ulid_event_and_audit(): void
    {
        $user = $this->userWith($this->all());
        $client = $this->client();

        $this->actingAs($user)
            ->post(route('tickets.store'), [
                'client_id' => $client->id,
                'subject' => 'Impresora no imprime',
                'description' => 'Falló tras cambio de tóner',
                'priority' => 'high',
            ])
            ->assertRedirect();

        $ticket = Ticket::firstOrFail();
        $this->assertSame('TKT-000001', $ticket->number);
        $this->assertSame(26, strlen($ticket->ulid));
        $this->assertSame(TicketStatus::New, $ticket->status);
        $this->assertSame($user->id, $ticket->created_by);
        $this->assertSame($user->id, $ticket->updated_by);
        $this->assertDatabaseHas('ticket_events', ['ticket_id' => $ticket->id, 'event_type' => 'created', 'to_value' => 'new']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tickets.created', 'subject_id' => $ticket->id, 'user_id' => $user->id]);
    }

    public function test_validation_rejects_missing_subject_and_foreign_equipment_or_site(): void
    {
        $user = $this->userWith($this->all());
        $client = $this->client();
        $other = $this->client();

        $this->actingAs($user)->post(route('tickets.store'), ['client_id' => $client->id])
            ->assertSessionHasErrors('subject');
        $this->actingAs($user)->post(route('tickets.store'), [
            'client_id' => $client->id, 'equipment_id' => $this->equipment($other)->id, 'subject' => 'Equipo ajeno',
        ])->assertSessionHasErrors('equipment_id');
        $this->actingAs($user)->post(route('tickets.store'), [
            'client_id' => $client->id, 'site_id' => $this->site($other)->id, 'subject' => 'Sede ajena',
        ])->assertSessionHasErrors('site_id');

        $this->assertSame(0, Ticket::count());
    }

    public function test_assignment_is_append_only_with_single_current_responsible(): void
    {
        $actor = $this->userWith($this->all());
        $first = $this->userWith([], 'technician', true);
        $second = $this->userWith([], 'technician', true);
        $ticket = $this->newTicket($actor);
        $service = app(TicketService::class);

        $service->assign($ticket, $first, $actor, 'Primer responsable');
        $service->assign($ticket, $second, $actor, 'Cambio de turno');

        $this->assertSame(2, TicketAssignment::where('ticket_id', $ticket->id)->count());
        $this->assertSame(1, TicketAssignment::where('ticket_id', $ticket->id)->whereNull('unassigned_at')->count());
        $this->assertSame($second->id, (int) $ticket->fresh()->currentAssignment->user_id);
        $this->assertSame(TicketStatus::Assigned, $ticket->fresh()->status);

        $service->unassign($ticket, $actor, 'Baja');
        $this->assertNull($ticket->fresh()->currentAssignment);
        $this->assertSame(2, TicketAssignment::where('ticket_id', $ticket->id)->count(), 'el historial se conserva');
        $this->assertDatabaseHas('audit_logs', ['action' => 'tickets.assigned', 'subject_id' => $ticket->id]);
    }

    public function test_assign_route_validates_user(): void
    {
        $actor = $this->userWith($this->all());
        $ticket = $this->newTicket($actor);

        $this->actingAs($actor)->post(route('tickets.assign', $ticket), ['user_id' => 99999])
            ->assertSessionHasErrors('user_id');
    }

    public function test_full_status_flow_and_invalid_transition(): void
    {
        $user = $this->userWith($this->all());
        $ticket = $this->newTicket($user);

        foreach (['assigned', 'in_progress', 'resolved', 'closed'] as $status) {
            $this->actingAs($user)
                ->patch(route('tickets.status', $ticket), ['status' => $status, 'note' => 'Paso '.$status])
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::Closed, $fresh->status);
        $this->assertNotNull($fresh->closed_at);
        $this->assertSame(4, $ticket->events()->where('event_type', 'status_changed')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'tickets.status_changed', 'subject_id' => $ticket->id]);

        $this->expectException(ValidationException::class);
        app(TicketService::class)->changeStatus($this->newTicket($user, 'Otro'), TicketStatus::Closed, $user);
    }

    public function test_close_requires_exact_close_permission(): void
    {
        $actor = $this->userWith($this->all());
        $ticket = $this->toResolved($this->newTicket($actor), $actor);

        $this->actingAs($this->userWith(['tickets.view', 'tickets.update']))
            ->patch(route('tickets.status', $ticket), ['status' => 'closed'])
            ->assertForbidden();
        $this->assertSame(TicketStatus::Resolved, $ticket->fresh()->status);

        $this->actingAs($this->userWith(['tickets.view', 'tickets.close']))
            ->patch(route('tickets.status', $ticket), ['status' => 'closed'])
            ->assertRedirect();
        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);
    }

    public function test_public_and_internal_comments(): void
    {
        $actor = $this->userWith($this->all());
        $technician = $this->userWith(['tickets.view', 'tickets.update'], 'technician', true);
        $ticket = $this->newTicket($actor);
        app(TicketService::class)->assign($ticket, $technician, $actor);

        $this->actingAs($actor)->post(route('tickets.comments.store', $ticket), ['body' => 'NOTA_INTERNA_SECRETA', 'is_internal' => 1])->assertRedirect();
        $this->actingAs($actor)->post(route('tickets.comments.store', $ticket), ['body' => 'Respuesta pública'])->assertRedirect();
        $this->actingAs($actor)->post(route('tickets.comments.store', $ticket), ['body' => ''])->assertSessionHasErrors('body');

        $this->assertSame(2, $ticket->comments()->count());
        $this->assertSame(1, $ticket->comments()->where('is_internal', true)->count());
        $this->assertSame(2, $ticket->events()->where('event_type', 'commented')->count());

        $this->actingAs($technician)->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Respuesta pública')
            ->assertDontSee('NOTA_INTERNA_SECRETA');
    }

    public function test_events_are_immutable(): void
    {
        $ticket = $this->newTicket();
        $event = TicketEvent::where('ticket_id', $ticket->id)->firstOrFail();

        try {
            $event->update(['to_value' => 'closed']);
            $this->fail('Un evento de ticket no debe poder modificarse.');
        } catch (LogicException) {
        }

        try {
            $event->delete();
            $this->fail('Un evento de ticket no debe poder eliminarse.');
        } catch (LogicException) {
        }

        $this->assertSame('new', $event->fresh()->to_value);
    }

    public function test_closed_ticket_cannot_rewrite_its_history(): void
    {
        $actor = $this->userWith($this->all());
        $ticket = $this->toResolved($this->newTicket($actor), $actor);
        app(TicketService::class)->changeStatus($ticket, TicketStatus::Closed, $actor);
        $eventsBefore = $ticket->events()->count();

        $this->actingAs($actor)->put(route('tickets.update', $ticket), ['subject' => 'Reescrito'])
            ->assertSessionHasErrors('status');
        $this->actingAs($actor)->post(route('tickets.comments.store', $ticket), ['body' => 'Tarde'])
            ->assertSessionHasErrors('status');
        $this->actingAs($actor)->post(route('tickets.assign', $ticket), ['user_id' => $actor->id])
            ->assertSessionHasErrors('status');
        $this->actingAs($actor)->patch(route('tickets.status', $ticket), ['status' => 'in_progress'])
            ->assertSessionHasErrors('status');

        $this->assertSame('Impresora no imprime', $ticket->fresh()->subject);
        $this->assertSame($eventsBefore, $ticket->events()->count());
        $this->assertSame(0, $ticket->comments()->count());
    }

    public function test_permissions_are_enforced(): void
    {
        $ticket = $this->newTicket();

        $this->actingAs($this->userWith([]))->get(route('tickets.index'))->assertForbidden();
        $this->actingAs($this->userWith(['tickets.view']))->post(route('tickets.store'), [
            'client_id' => $this->client()->id, 'subject' => 'Sin permiso',
        ])->assertForbidden();
        $this->actingAs($this->userWith(['tickets.view']))->post(route('tickets.assign', $ticket), [
            'user_id' => $ticket->created_by,
        ])->assertForbidden();
        $this->assertSame(1, Ticket::count());
    }

    public function test_disabled_module_returns_403_and_keeps_data(): void
    {
        $user = $this->userWith($this->all());
        $ticket = $this->newTicket($user);
        Module::where('key', 'tickets')->update(['enabled' => false]);

        $this->actingAs($user)->get(route('tickets.index'))->assertForbidden();
        $this->actingAs($user)->get(route('tickets.show', $ticket))->assertForbidden();
        $this->assertNotNull($ticket->fresh());
    }

    public function test_foreign_or_unknown_ulid_returns_404(): void
    {
        $actor = $this->userWith($this->all());
        $technician = $this->userWith(['tickets.view', 'tickets.update', 'tickets.close'], 'technician', true);
        $ticket = $this->newTicket($actor);

        $this->actingAs($actor)->get('/tickets/01JZZZZZZZZZZZZZZZZZZZZZZZ')->assertNotFound();
        $this->actingAs($actor)->get('/tickets/'.$ticket->id)->assertNotFound(); // la PK interna no es enrutable

        // Ticket no asignado al técnico: 404, no 403 (no revela su existencia).
        $this->actingAs($technician)->get(route('tickets.show', $ticket))->assertNotFound();
        $this->actingAs($technician)->post(route('tickets.comments.store', $ticket), ['body' => 'x'])->assertNotFound();

        app(TicketService::class)->assign($ticket, $technician, $actor);
        $this->actingAs($technician)->get(route('tickets.show', $ticket))->assertOk();
    }

    public function test_ticket_converts_to_traceable_maintenance_service(): void
    {
        $actor = $this->userWith(array_merge($this->all(), ['services.view', 'services.create']));
        $this->enableModules(['services']);
        $client = $this->client();
        $equipment = $this->equipment($client);
        $ticket = app(TicketService::class)->create([
            'client_id' => $client->id,
            'equipment_id' => $equipment->id,
            'subject' => 'Ruido en ventilador',
        ], $actor);

        $this->actingAs($actor)
            ->post(route('tickets.service.store', $ticket), ['service_type' => ServiceType::Corrective->value])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $service = Service::firstOrFail();
        $this->assertSame($service->id, (int) $ticket->fresh()->service_id);
        $this->assertSame(ServiceType::Corrective->value, $service->service_type instanceof \BackedEnum ? $service->service_type->value : $service->service_type);
        $this->assertSame($client->id, (int) $service->client_id);
        $this->assertTrue($service->equipment()->whereKey($equipment->id)->exists());
        $this->assertDatabaseHas('ticket_events', ['ticket_id' => $ticket->id, 'event_type' => 'service_linked', 'to_value' => $service->number]);

        // Segunda conversión: rechazada, no duplica el servicio.
        $this->actingAs($actor)
            ->post(route('tickets.service.store', $ticket), ['service_type' => ServiceType::Preventive->value])
            ->assertSessionHasErrors('service_type');
        $this->assertSame(1, Service::count());

        // Sin services.create: 403.
        $other = $this->newTicket($actor, 'Otro');
        $this->actingAs($this->userWith($this->all()))
            ->post(route('tickets.service.store', $other), ['service_type' => 'corrective'])
            ->assertForbidden();
    }

    public function test_assigned_technician_can_work_and_close_own_ticket_with_matrix_permissions(): void
    {
        $actor = $this->userWith($this->all());
        // Permisos exactos de la matriz D098 para technician.
        $technician = $this->userWith(['tickets.view', 'tickets.update', 'tickets.close'], 'technician', true);
        $ticket = $this->newTicket($actor);
        app(TicketService::class)->assign($ticket, $technician, $actor);

        foreach (['in_progress', 'resolved', 'closed'] as $status) {
            $this->actingAs($technician)
                ->patch(route('tickets.status', $ticket), ['status' => $status])
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);
        $this->actingAs($technician)->patch(route('tickets.status', $this->newTicket($actor, 'Otro')), ['status' => 'cancelled'])
            ->assertNotFound();
    }
}
