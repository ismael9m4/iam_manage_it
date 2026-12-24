<?php

namespace Tests\Integration;

use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Organization;
use App\Models\User;
use App\Services\Helpdesk\TicketService;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Fase 10 contra PostgreSQL real (phpunit.integration.xml): tablas, índices,
 * CHECK, únicos parciales y triggers de historial append-only (D091, D092, D095).
 */
class PostgresPhase10SchemaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['TKT', 'REQ', 'CHG', 'SIT', 'CAS'] as $prefix) {
            DocumentSequence::firstOrCreate(['prefix' => $prefix], ['next_number' => 1]);
        }
        $org = Organization::create(['name' => 'Org PG', 'tax_id' => '20-11111111-1', 'active' => true]);
        $this->user = User::create([
            'organization_id' => $org->id, 'name' => 'PG', 'email' => 'pg@example.com', 'password' => 'secret', 'active' => true,
        ]);
    }

    private function equipment(): Equipment
    {
        return Equipment::factory()->create(['equipment_type_id' => EquipmentType::factory()->create()->id]);
    }

    /** @return array<int, string> */
    private function indexes(string $table): array
    {
        return array_column(DB::select('SELECT indexname FROM pg_indexes WHERE tablename = ?', [$table]), 'indexname');
    }

    private function assertRejected(callable $statement, string $message): void
    {
        try {
            // Savepoint: el error no aborta la transacción de RefreshDatabase.
            DB::transaction(fn () => $statement());
            $this->fail($message);
        } catch (QueryException $e) {
            $this->assertStringContainsString('23001', $e->getCode().' '.$e->getMessage(), $message); // restrict_violation
        }
    }

    public function test_phase10_tables_exist(): void
    {
        foreach ([
            'sites', 'cases', 'case_tickets', 'case_equipment', 'case_events', 'tickets', 'ticket_assignments',
            'ticket_comments', 'ticket_events', 'service_requests', 'change_requests', 'inventory_detections',
            'equipment_responsibilities', 'inventory_baselines', 'inventory_baseline_equipment', 'dependencies',
            'chat_identities', 'chat_messages',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        foreach (['inventory_detections', 'dependencies', 'chat_identities'] as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'ulid'), "{$table}.ulid");
        }
        $this->assertTrue(Schema::hasColumn('equipment', 'site_id'));
        $this->assertTrue(Schema::hasColumn('services', 'site_id'));
        $this->assertTrue(Schema::hasColumn('services', 'visit_address'), 'compatibilidad conservada');
    }

    public function test_required_indexes_exist(): void
    {
        $this->assertContains('tickets_status_created_at_index', $this->indexes('tickets'));
        $this->assertContains('ticket_assignments_ticket_id_unassigned_at_index', $this->indexes('ticket_assignments'));
        $this->assertContains('ticket_assignments_vigente_unique', $this->indexes('ticket_assignments'));
        $this->assertContains('inventory_detections_detected_at_equipment_id_index', $this->indexes('inventory_detections'));
        $this->assertContains('inventory_detections_site_id_detected_at_index', $this->indexes('inventory_detections'));
        $this->assertContains('equipment_responsibilities_equipment_id_unassigned_at_index', $this->indexes('equipment_responsibilities'));
        $this->assertContains('equipment_responsibilities_vigente_unique', $this->indexes('equipment_responsibilities'));
        $this->assertContains('sites_client_id_active_index', $this->indexes('sites'));
        $this->assertContains('chat_messages_google_message_id_unique', $this->indexes('chat_messages'));
        $this->assertContains('dependencies_source_type_source_id_index', $this->indexes('dependencies'));
        $this->assertContains('services_site_id_requested_at_index', $this->indexes('services'));
    }

    public function test_chat_message_id_is_unique(): void
    {
        DB::table('chat_messages')->insert(['google_message_id' => 'spaces/a/messages/1', 'created_at' => now(), 'updated_at' => now()]);

        $this->expectException(QueryException::class);
        DB::table('chat_messages')->insert(['google_message_id' => 'spaces/a/messages/1', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_only_one_current_responsible_per_equipment(): void
    {
        $equipment = $this->equipment();
        $row = ['equipment_id' => $equipment->id, 'user_id' => $this->user->id, 'assigned_by' => $this->user->id, 'assigned_at' => now()];
        DB::table('equipment_responsibilities')->insert($row);

        $this->expectException(QueryException::class);
        DB::table('equipment_responsibilities')->insert($row);
    }

    public function test_check_constraints(): void
    {
        $this->expectException(QueryException::class);
        DB::table('change_requests')->insert([
            'number' => 'CHG-X', 'title' => 'x', 'risk' => 'extreme', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_request_type_check(): void
    {
        $this->expectException(QueryException::class);
        DB::table('service_requests')->insert([
            'number' => 'REQ-X', 'type' => 'texto libre', 'description' => 'x', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_ticket_history_cannot_be_rewritten_at_database_level(): void
    {
        $ticket = app(TicketService::class)->create([
            'client_id' => Client::factory()->create()->id,
            'subject' => 'Inmutable',
        ], $this->user);
        $eventId = DB::table('ticket_events')->where('ticket_id', $ticket->id)->value('id');

        $this->assertRejected(fn () => DB::table('ticket_events')->where('id', $eventId)->update(['to_value' => 'closed']), 'UPDATE de evento');
        $this->assertRejected(fn () => DB::table('ticket_events')->where('id', $eventId)->delete(), 'DELETE directo de evento');

        // Cerrar una asignación vigente sí está permitido; reabrirla o cambiar su titular no.
        app(TicketService::class)->assign($ticket, $this->user, $this->user);
        app(TicketService::class)->unassign($ticket, $this->user, 'Baja');
        $assignment = DB::table('ticket_assignments')->where('ticket_id', $ticket->id)->first();
        $this->assertNotNull($assignment->unassigned_at);
        $this->assertRejected(fn () => DB::table('ticket_assignments')->where('id', $assignment->id)->update(['unassigned_at' => null]), 'reabrir asignación');

        // Borrado en cascada por FK (pg_trigger_depth() > 1) se permite: no rompe relaciones.
        DB::table('tickets')->where('id', $ticket->id)->delete();
        $this->assertSame(0, DB::table('ticket_events')->where('ticket_id', $ticket->id)->count());
    }

    public function test_detections_and_baselines_are_append_only_at_database_level(): void
    {
        $inventory = app(InventoryService::class);
        $equipment = $this->equipment();
        $detection = $inventory->recordDetection(['raw_identifier' => 'SN-PG'], $this->user);

        // NULL -> equipo: permitido (identificación).
        $inventory->identify($detection, $equipment, $this->user);
        $this->assertSame($equipment->id, (int) DB::table('inventory_detections')->where('id', $detection->id)->value('equipment_id'));

        $other = $this->equipment();
        $this->assertRejected(fn () => DB::table('inventory_detections')->where('id', $detection->id)->update(['equipment_id' => $other->id]), 'reidentificar');
        $this->assertRejected(fn () => DB::table('inventory_detections')->where('id', $detection->id)->update(['raw_identifier' => 'X']), 'reescribir identificador');
        $this->assertRejected(fn () => DB::table('inventory_detections')->where('id', $detection->id)->delete(), 'borrar detección');

        $baseline = $inventory->createBaseline('2026-12', null, $this->user);
        $item = DB::table('inventory_baseline_equipment')->where('baseline_id', $baseline->id)->first();
        $this->assertRejected(fn () => DB::table('inventory_baseline_equipment')->where('id', $item->id)->update(['snapshot' => '{}']), 'alterar baseline');

        $this->expectException(QueryException::class);
        DB::table('inventory_baselines')->insert(['month' => '2026-12', 'site_key' => 'global', 'created_at' => now(), 'updated_at' => now()]);
    }
}
