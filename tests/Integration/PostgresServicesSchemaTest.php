<?php

namespace Tests\Integration;

use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\Organization;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\User;
use App\Services\ServiceService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Suite de integración del módulo Services contra PostgreSQL real (phpunit.integration.xml).
 * Valida restricciones de BD que solo PostgreSQL impone: UNIQUE de número, índice parcial
 * UNIQUE de asignación vigente, CHECK de service_actions y FKs.
 */
class PostgresServicesSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DocumentSequence::firstOrCreate(
            ['prefix' => 'OS'],
            ['next_number' => 1]
        );
    }

    private function service(): Service
    {
        return Service::factory()->create();
    }

    public function test_service_number_is_unique_in_postgres(): void
    {
        $svc = $this->service();

        $this->expectException(QueryException::class);
        DB::table('services')->insert([
            'ulid' => (string) Str::ulid(),
            'number' => $svc->number,
            'client_id' => $svc->client_id,
            'service_type' => 'corrective',
            'priority' => 'normal',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_services_fulfill_d019_no_specialist_column(): void
    {
        $svc = $this->service();

        // D019: services no tiene specialist_id. Esta columna NO debe existir.
        $columns = DB::select("SELECT column_name FROM information_schema.columns WHERE table_name = 'services'");
        $names = array_map(fn ($c) => $c->column_name, $columns);
        $this->assertNotContains('specialist_id', $names);
    }

    public function test_a_service_can_only_have_one_current_assignment_in_postgres(): void
    {
        $svc = Service::factory()->create();
        $specialistA = Specialist::factory()->create();
        $specialistB = Specialist::factory()->create();

        $org = Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Integration Org', 'active' => true]
        );
        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Test User',
            'email' => uniqid().'@integration.test',
            'password' => 'password',
            'active' => true,
        ]);

        $this->expectException(QueryException::class);
        DB::table('service_assignments')->insert([
            [
                'service_id' => $svc->id,
                'specialist_id' => $specialistA->id,
                'assigned_by' => $user->id,
                'assigned_at' => now(),
            ],
            [
                'service_id' => $svc->id,
                'specialist_id' => $specialistB->id,
                'assigned_by' => $user->id,
                'assigned_at' => now(),
            ],
        ]);
    }

    public function test_service_actions_require_technical_action_or_custom_label(): void
    {
        $svc = $this->service();

        $this->expectException(QueryException::class);
        DB::table('service_actions')->insert([
            'service_id' => $svc->id,
            // ni technical_action_id ni custom_label → CHECK violado
        ]);
    }

    public function test_service_appointments_require_valid_service(): void
    {
        $this->expectException(QueryException::class);
        DB::table('appointments')->insert([
            'service_id' => 999999,
            'starts_at' => now()->addDay(),
            'status' => 'scheduled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_service_events_require_service(): void
    {
        $this->expectException(QueryException::class);
        DB::table('service_events')->insert([
            'service_id' => null,
            'event_type' => 'x',
            'created_at' => now(),
        ]);
    }

    public function test_service_accepts_owned_equipment_with_string_client_id(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->forClient($client)->create();

        // El HTTP entrega client_id como string; owner_client_id sale de BD como int.
        // El !== estricto previo a la corrección rechazaba equipos legítimos ('5' !== 5).
        $svc = app(ServiceService::class)->create([
            'client_id' => (string) $client->id,
            'service_type' => 'corrective',
        ], [$equipment->id], null);

        $this->assertDatabaseHas('service_equipment', [
            'service_id' => $svc->id,
            'equipment_id' => $equipment->id,
        ]);
    }

    public function test_service_rejects_unrelated_equipment_in_postgres(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $equipmentB = Equipment::factory()->forClient($clientB)->create();

        try {
            app(ServiceService::class)->create([
                'client_id' => $clientA->id,
                'service_type' => 'corrective',
            ], [$equipmentB->id], null);

            $this->fail('El servicio no debió admitir equipo de otro cliente.');
        } catch (\LogicException $e) {
            $this->assertStringContainsStringIgnoringCase('no pertenece', $e->getMessage());
        }
    }
}
