<?php

namespace Tests\Integration;

use App\Models\Client;
use App\Models\Plan;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F9-C — Restricciones de BD de document_type en PostgreSQL:
 * - CHECK(document_type in dni|cuit)
 * - NOT NULL (la base está vacía: no hay filas históricas)
 * - SIN UNIQUE global sobre affiliation_number (D06): múltiples afiliaciones válidas.
 */
class PostgresFase9CSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_type_check_is_enforced(): void
    {
        $client = Client::factory()->company()->create(['cuit' => '30-71111111-4']);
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
            'billing_day' => 1,
            'document_type' => 'passport',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_document_type_not_null_is_enforced(): void
    {
        $client = Client::factory()->create(['dni' => '20123456']);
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
            'billing_day' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_multiple_affiliations_with_same_document_are_allowed(): void
    {
        $client = Client::factory()->create(['dni' => '20123456']);
        $plan = Plan::factory()->create();

        $common = [
            'client_id' => $client->id,
            'plan_id' => $plan->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
            'monthly_amount' => 1000,
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 1,
            'document_type' => 'dni',
            'affiliation_number' => '20123456',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('affiliations')->insert($common);
        DB::table('affiliations')->insert($common);

        $this->assertSame(2, DB::table('affiliations')->where('client_id', $client->id)->count());
    }
}
