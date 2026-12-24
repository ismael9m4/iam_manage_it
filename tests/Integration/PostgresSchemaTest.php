<?php

namespace Tests\Integration;

use App\Enums\AffiliationStatus;
use App\Models\Client;
use App\Models\EquipmentType;
use App\Models\Plan;
use App\Services\AffiliationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Suite de integración ejecutada contra PostgreSQL real (phpunit.integration.xml).
 * Valida restricciones de BD (FK, CHECK, UNIQUE) y el flujo completo de Fase 1.
 */
class PostgresSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function friend(): Client
    {
        return Client::factory()->create();
    }

    public function test_happy_path_creates_client_plan_affiliation(): void
    {
        $type = EquipmentType::factory()->create(['name' => 'Servidor']);
        $plan = Plan::factory()->create(['monthly_price' => 24000]);
        $plan->items()->create(['equipment_type_id' => $type->id, 'quantity' => 3]);
        $client = $this->friend();

        $affiliation = app(AffiliationService::class)->create($client, $plan, [
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'quarterly',
            'charging_mode' => 'due',
            'billing_day' => 15,
        ]);

        $this->assertSame('24000.00', $affiliation->monthly_amount);
        $this->assertSame(AffiliationStatus::Active, $affiliation->status);
        $this->assertSame(1, DB::table('affiliation_status_histories')->where('affiliation_id', $affiliation->id)->count());
    }

    public function test_unique_plan_items_is_enforced_by_database(): void
    {
        $type = EquipmentType::factory()->create();
        $plan = Plan::factory()->create();
        $plan->items()->create(['equipment_type_id' => $type->id, 'quantity' => 1]);

        $this->expectException(QueryException::class);
        DB::table('plan_items')->insert([
            'plan_id' => $plan->id,
            'equipment_type_id' => $type->id,
            'quantity' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_plan_items_quantity_check_is_enforced(): void
    {
        $type = EquipmentType::factory()->create();
        $plan = Plan::factory()->create();

        $this->expectException(QueryException::class);
        DB::table('plan_items')->insert([
            'plan_id' => $plan->id,
            'equipment_type_id' => $type->id,
            'quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_affiliations_billing_day_check_is_enforced(): void
    {
        $client = $this->friend();
        $plan = Plan::factory()->create();

        $this->expectException(QueryException::class);
        DB::table('affiliations')->insert([
            'client_id' => $client->id,
            'plan_id' => $plan->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
            'monthly_amount' => 1000,
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 32,
            'document_type' => 'dni',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_affiliations_fk_is_enforced(): void
    {
        $plan = Plan::factory()->create();

        $this->expectException(QueryException::class);
        DB::table('affiliations')->insert([
            'client_id' => 999999,
            'plan_id' => $plan->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
            'monthly_amount' => 1000,
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 1,
            'document_type' => 'dni',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
