<?php

namespace Tests\Integration;

use App\Enums\GuaranteePeriodUnit;
use App\Enums\ServiceStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Suite de integración PostgreSQL real para Fase 7 (phpunit.integration.xml).
 * Valida restricciones que solo PostgreSQL impone: UNIQUE guarantees.ulid,
 * CHECKs (period_value>0, period_unit IN, end_date>=start_date, status IN) y FKs
 * label_generation_items → label_generations (cascade).
 *
 * NOTA: los Feature tests ya cubren lógica en SQLite; aquí se cubre el contrato de schema.
 */
class PostgresQrLabelsSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_guarantee_ulid_is_unique_in_postgres(): void
    {
        $client = Client::factory()->create();
        $type = EquipmentType::factory()->create();
        $equipment = Equipment::factory()->create(['equipment_type_id' => $type->id]);
        $service = $this->finishedService($client, $equipment);

        $ulid = Str::ulid()->toString();

        DB::table('guarantees')->insert($this->guaranteeRow($service, $equipment, $client, $ulid));

        $this->expectException(QueryException::class);
        DB::table('guarantees')->insert($this->guaranteeRow($service, $equipment, $client, $ulid));
    }

    protected function guaranteeRow(Service $service, Equipment $equipment, Client $client, string $ulid): array
    {
        return [
            'ulid' => $ulid,
            'service_id' => $service->id,
            'equipment_id' => $equipment->id,
            'client_id' => $client->id,
            'start_date' => now()->toDateString(),
            'period_value' => 90,
            'period_unit' => GuaranteePeriodUnit::Days->value,
            'end_date' => now()->addDays(90)->toDateString(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    public function test_guarantee_period_value_must_be_positive(): void
    {
        $client = Client::factory()->create();
        $type = EquipmentType::factory()->create();
        $equipment = Equipment::factory()->create(['equipment_type_id' => $type->id]);
        $service = $this->finishedService($client, $equipment);

        $this->expectException(QueryException::class);
        DB::table('guarantees')->insert([
            'ulid' => Str::ulid()->toString(),
            'service_id' => $service->id,
            'equipment_id' => $equipment->id,
            'client_id' => $client->id,
            'start_date' => now()->toDateString(),
            'period_value' => 0,
            'period_unit' => GuaranteePeriodUnit::Days->value,
            'end_date' => now()->toDateString(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_guarantee_period_unit_restricted(): void
    {
        $client = Client::factory()->create();
        $type = EquipmentType::factory()->create();
        $equipment = Equipment::factory()->create(['equipment_type_id' => $type->id]);
        $service = $this->finishedService($client, $equipment);

        $this->expectException(QueryException::class);
        DB::table('guarantees')->insert([
            'ulid' => Str::ulid()->toString(),
            'service_id' => $service->id,
            'equipment_id' => $equipment->id,
            'client_id' => $client->id,
            'start_date' => now()->toDateString(),
            'period_value' => 90,
            'period_unit' => 'weeks',
            'end_date' => now()->addDays(90)->toDateString(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_guarantee_end_date_must_not_precede_start(): void
    {
        $client = Client::factory()->create();
        $type = EquipmentType::factory()->create();
        $equipment = Equipment::factory()->create(['equipment_type_id' => $type->id]);
        $service = $this->finishedService($client, $equipment);

        $this->expectException(QueryException::class);
        DB::table('guarantees')->insert([
            'ulid' => Str::ulid()->toString(),
            'service_id' => $service->id,
            'equipment_id' => $equipment->id,
            'client_id' => $client->id,
            'start_date' => now()->toDateString(),
            'period_value' => 90,
            'period_unit' => GuaranteePeriodUnit::Days->value,
            'end_date' => now()->subDays(1)->toDateString(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_guarantee_status_restricted(): void
    {
        $client = Client::factory()->create();
        $type = EquipmentType::factory()->create();
        $equipment = Equipment::factory()->create(['equipment_type_id' => $type->id]);
        $service = $this->finishedService($client, $equipment);

        $this->expectException(QueryException::class);
        DB::table('guarantees')->insert([
            'ulid' => Str::ulid()->toString(),
            'service_id' => $service->id,
            'equipment_id' => $equipment->id,
            'client_id' => $client->id,
            'start_date' => now()->toDateString(),
            'period_value' => 90,
            'period_unit' => GuaranteePeriodUnit::Days->value,
            'end_date' => now()->addDays(90)->toDateString(),
            'status' => 'expired',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_label_generation_items_require_generation(): void
    {
        $this->expectException(QueryException::class);
        DB::table('label_generation_items')->insert([
            'generation_id' => 999999,
            'equipment_id' => null,
            'service_id' => null,
            'created_at' => now(),
        ]);
    }

    protected function finishedService(Client $client, Equipment $equipment): Service
    {
        $service = Service::factory()->create([
            'client_id' => $client->id,
            'status' => ServiceStatus::Finished,
            'finished_at' => now()->subDay(),
            'summary_for_history' => 'Resumen',
        ]);
        $service->equipment()->attach($equipment->id);

        return $service;
    }
}
