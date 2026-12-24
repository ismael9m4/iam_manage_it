<?php

namespace Tests\Integration;

use App\Models\Budget;
use App\Models\Client;
use App\Models\Organization;
use App\Services\BudgetService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * budgets.client_id NULLABLE + budgets.client_name + CHECK de destinatario (D066).
 *
 * Verifica el esquema REAL en PostgreSQL: la suite SQLite no puede garantizar que el
 * CHECK ni la nulabilidad se apliquen igual en el motor de producción.
 */
class PostgresBudgetSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_client_id_is_nullable(): void
    {
        $columns = collect(Schema::getColumns('budgets'))->keyBy('name');

        $this->assertTrue(
            $columns['client_id']['nullable'],
            'budgets.client_id debe admitir NULL (destinatario en texto libre).',
        );

        $this->assertTrue(
            $columns['client_name']['nullable'],
            'budgets.client_name debe admitir NULL (destinatario con cliente registrado).',
        );
    }

    public function test_budget_without_client_and_without_name_is_rejected(): void
    {
        $this->expectException(QueryException::class);

        DB::table('budgets')->insert([
            'number' => 'PRE-900001',
            'issue_date' => now()->toDateString(),
            'status' => 'draft',
            'currency' => 'ARS',
            'subtotal' => 0,
            'discount_total' => 0,
            'tax_amount' => 0,
            'total' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_budget_with_only_free_text_recipient_is_accepted(): void
    {
        $id = DB::table('budgets')->insertGetId([
            'number' => 'PRE-900002',
            'client_name' => 'Consignatario texto libre',
            'issue_date' => now()->toDateString(),
            'status' => 'draft',
            'currency' => 'ARS',
            'subtotal' => 0,
            'discount_total' => 0,
            'tax_amount' => 0,
            'total' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('budgets')->where('id', $id)->first();

        $this->assertNull($row->client_id);
        $this->assertSame('Consignatario texto libre', $row->client_name);
    }

    public function test_budget_with_registered_client_and_free_text_is_accepted_by_schema(): void
    {
        $client = Client::factory()->create();

        $id = DB::table('budgets')->insertGetId([
            'number' => 'PRE-900003',
            'client_id' => $client->id,
            'client_name' => 'Texto que el servicio descarta',
            'issue_date' => now()->toDateString(),
            'status' => 'draft',
            'currency' => 'ARS',
            'subtotal' => 0,
            'discount_total' => 0,
            'tax_amount' => 0,
            'total' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertNotNull($id);
    }

    public function test_budget_client_fk_is_preserved(): void
    {
        $fk = collect(Schema::getForeignKeys('budgets'))
            ->firstWhere('columns', ['client_id']);

        $this->assertNotNull($fk, 'Debe mantenerse la FK budgets.client_id → clients.id.');
        $this->assertSame('restrict', strtolower((string) $fk['on_delete']));
    }

    public function test_free_text_budget_flows_through_the_service_in_postgres(): void
    {
        Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true],
        );

        $budget = app(BudgetService::class)->create([
            'client_id' => null,
            'client_name' => 'Receptor genérico',
            'discount_total' => 0,
            'tax_rate' => 21,
            'currency' => 'ARS',
        ], [
            ['kind' => 'labor', 'description' => 'Mano de obra', 'quantity' => 2, 'unit_price' => 1000],
        ], null);

        $budget->refresh();

        $this->assertNull($budget->client_id);
        $this->assertSame('Receptor genérico', $budget->client_name);
        $this->assertSame('2000.00', $budget->subtotal);
        $this->assertSame('2420.00', $budget->total);
    }

    public function test_existing_client_budget_still_works_in_postgres(): void
    {
        Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true],
        );

        $client = Client::factory()->create();

        $budget = app(BudgetService::class)->create([
            'client_id' => $client->id,
            'discount_total' => 0,
            'tax_rate' => null,
            'currency' => 'ARS',
        ], [
            ['kind' => 'product', 'description' => 'Producto', 'quantity' => 1, 'unit_price' => 500],
        ], null);

        $budget->refresh();

        $this->assertSame($client->id, $budget->client_id);
        $this->assertTrue($budget->hasRegisteredClient());
        $this->assertCount(1, Budget::where('client_id', $client->id)->get());
    }
}
