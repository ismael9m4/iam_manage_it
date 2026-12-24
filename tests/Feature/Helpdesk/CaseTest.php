<?php

namespace Tests\Feature\Helpdesk;

use App\Enums\TicketStatus;
use App\Models\TechnicalCase;
use App\Services\Helpdesk\TicketService;
use Tests\Feature\Phase10\Phase10TestCase;

/** Casos como contenedor de seguimiento que agrupa tickets (y sus servicios) — D097. */
class CaseTest extends Phase10TestCase
{
    /** @return array<int, string> */
    private function perms(): array
    {
        return ['cases.view', 'cases.create', 'cases.update', 'cases.close', 'tickets.view', 'tickets.create', 'tickets.update', 'tickets.assign', 'tickets.close'];
    }

    public function test_case_creation_validates_and_records_event(): void
    {
        $user = $this->userWith($this->perms());
        $client = $this->client();

        $this->actingAs($user)->post(route('cases.store'), ['client_id' => $client->id])->assertSessionHasErrors('title');
        $this->actingAs($user)->post(route('cases.store'), ['client_id' => $client->id, 'title' => 'Red caída', 'priority' => 'high'])
            ->assertRedirect();

        $case = TechnicalCase::firstOrFail();
        $this->assertSame('CAS-0000001', $case->number);
        $this->assertDatabaseHas('case_events', ['case_id' => $case->id, 'event_type' => 'created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cases.created', 'subject_id' => $case->id]);
        $this->actingAs($user)->get(route('cases.show', $case))->assertOk()->assertSee('Red caída');

        $this->actingAs($this->userWith(['cases.view']))->post(route('cases.store'), ['client_id' => $client->id, 'title' => 'X'])
            ->assertForbidden();
    }

    public function test_case_groups_tickets_and_closes_only_when_they_are_closed(): void
    {
        $user = $this->userWith($this->perms());
        $client = $this->client();
        $this->actingAs($user)->post(route('cases.store'), ['client_id' => $client->id, 'title' => 'Incidente mayor']);
        $case = TechnicalCase::firstOrFail();

        $tickets = app(TicketService::class);
        $created = $tickets->create(['client_id' => $client->id, 'subject' => 'Con caso al crear', 'case_id' => $case->id], $user);
        $linked = $tickets->create(['client_id' => $client->id, 'subject' => 'Vinculado luego'], $user);
        $foreign = $tickets->create(['client_id' => $this->client()->id, 'subject' => 'Otro cliente'], $user);

        $this->actingAs($user)->post(route('cases.tickets.store', $case), ['ticket_number' => $linked->number])->assertRedirect();
        $this->actingAs($user)->post(route('cases.tickets.store', $case), ['ticket_number' => $foreign->number])->assertSessionHasErrors('ticket');
        $this->actingAs($user)->post(route('cases.tickets.store', $case), ['ticket_number' => $linked->number])->assertSessionHasErrors('ticket');

        $this->assertEqualsCanonicalizing([$created->id, $linked->id], $case->tickets()->pluck('tickets.id')->all());
        $this->actingAs($user)->get(route('cases.show', $case))->assertOk()->assertSee($created->number)->assertSee($linked->number);

        $this->actingAs($user)->post(route('cases.close', $case), ['resolution_summary' => 'Resuelto todo'])
            ->assertSessionHasErrors('resolution_summary');

        foreach ([$created, $linked] as $ticket) {
            foreach ([TicketStatus::Assigned, TicketStatus::InProgress, TicketStatus::Resolved, TicketStatus::Closed] as $status) {
                $tickets->changeStatus($ticket, $status, $user);
            }
        }

        $this->actingAs($user)->post(route('cases.close', $case), ['resolution_summary' => 'Resuelto todo'])->assertRedirect();
        $this->assertSame('closed', $case->fresh()->status);
        $this->assertNotNull($case->fresh()->closed_at);
        $this->assertDatabaseHas('case_events', ['case_id' => $case->id, 'event_type' => 'closed']);

        // Caso cerrado: no admite nuevos vínculos.
        $late = $tickets->create(['client_id' => $client->id, 'subject' => 'Tarde'], $user);
        $this->actingAs($user)->post(route('cases.tickets.store', $case), ['ticket_number' => $late->number])->assertSessionHasErrors('status');
    }
}
