<?php

namespace Tests\Integration;

use App\Models\Affiliation;
use App\Models\Client;
use App\Models\DocumentSequence;
use App\Services\Finance\AllocationService;
use App\Services\Finance\ChargeService;
use App\Services\Finance\PaymentService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Suite de integración financiera contra PostgreSQL real (phpunit.integration.xml).
 * Valida restricciones de BD (FK, CHECK de signo, UNIQUE parcial, decimal) y el flujo
 * completo de Fase 2 que solo PostgreSQL impone.
 */
class PostgresFinanceSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // PaymentService genera referencias PAY- vía DocumentSequence (D017). RefreshDatabase
        // no corre seeders, así que se garantiza la fila de secuencia PAY (mismo patrón que FinanceTestCase).
        DocumentSequence::firstOrCreate(
            ['prefix' => 'PAY'],
            ['next_number' => 1]
        );
    }

    private function client(): Client
    {
        return Client::factory()->create();
    }

    public function test_financial_amount_nonzero_check_is_enforced(): void
    {
        $client = $this->client();

        $this->expectException(QueryException::class);
        DB::table('financial_movements')->insert([
            'client_id' => $client->id,
            'type' => 'charge',
            'amount' => 0,
            'occurred_at' => now(),
            'concept' => 'Nulo',
            'created_at' => now(),
        ]);
    }

    public function test_refund_amount_positive_check_is_enforced(): void
    {
        $client = $this->client();

        $this->expectException(QueryException::class);
        DB::table('refunds')->insert([
            'client_id' => $client->id,
            'amount' => 0,
            'reason_category' => 'credit_balance',
            'reason' => 'test',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_membership_fee_partial_unique_index_is_enforced(): void
    {
        $client = $this->client();
        $affiliation = Affiliation::factory()->create(['client_id' => $client->id, 'status' => 'active']);

        $common = [
            'client_id' => $client->id,
            'type' => 'charge',
            'subtype' => 'membership_fee',
            'amount' => 1000,
            'occurred_at' => now(),
            'concept' => 'Cuota',
            'affiliation_id' => $affiliation->id,
            'period_year' => 2026,
            'period_month' => 8,
            'created_at' => now(),
        ];

        DB::table('financial_movements')->insert($common);

        // Segunda fila del mismo afiliado+período+membership_fee → viola el índice único parcial.
        $this->expectException(QueryException::class);
        DB::table('financial_movements')->insert($common);
    }

    public function test_membership_fee_unique_index_allows_different_period(): void
    {
        $client = $this->client();
        $affiliation = Affiliation::factory()->create(['client_id' => $client->id, 'status' => 'active']);

        $base = [
            'client_id' => $client->id,
            'type' => 'charge',
            'subtype' => 'membership_fee',
            'amount' => 1000,
            'occurred_at' => now(),
            'concept' => 'Cuota',
            'affiliation_id' => $affiliation->id,
            'created_at' => now(),
        ];

        DB::table('financial_movements')->insert([...$base, 'period_year' => 2026, 'period_month' => 7]);
        DB::table('financial_movements')->insert([...$base, 'period_year' => 2026, 'period_month' => 8]);

        $this->assertSame(2, DB::table('financial_movements')->where('affiliation_id', $affiliation->id)->count());
    }

    public function test_membership_fee_unique_index_allows_non_membership_subtype(): void
    {
        $client = $this->client();
        $affiliation = Affiliation::factory()->create(['client_id' => $client->id, 'status' => 'active']);

        $base = [
            'client_id' => $client->id,
            'type' => 'charge',
            'amount' => 1000,
            'occurred_at' => now(),
            'concept' => 'Cuota',
            'affiliation_id' => $affiliation->id,
            'period_year' => 2026,
            'period_month' => 8,
            'created_at' => now(),
        ];

        DB::table('financial_movements')->insert([...$base, 'subtype' => 'other']);
        DB::table('financial_movements')->insert([...$base, 'subtype' => 'membership_fee']);

        $this->assertSame(2, DB::table('financial_movements')->where('affiliation_id', $affiliation->id)->count());
    }

    public function test_service_flow_forbids_overallocation(): void
    {
        $client = $this->client();
        $charges = app(ChargeService::class);
        $payments = app(PaymentService::class);
        $allocations = app(AllocationService::class);

        $charge = $charges->createManual($client, 200, 'Cuota');
        $payment = $payments->create($client, 100, 'Pago');

        $allocations->allocate($payment, $charge, 70);

        // Segundo intento concurrente-estilo → bloqueado por el lock pesimista + cheques.
        $this->expectException(\LogicException::class);
        $allocations->allocate($payment, $charge, 70);
    }
}
