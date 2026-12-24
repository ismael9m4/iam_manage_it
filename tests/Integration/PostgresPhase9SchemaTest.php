<?php

namespace Tests\Integration;

use App\Models\Client;
use App\Models\Country;
use App\Models\Specialist;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Fase 9 contra PostgreSQL real (phpunit.integration.xml):
 * F9-B — catálogo countries y address_country nullable (regresión 23502 → 502).
 * F9-D — specialists.has_mobility boolean default false.
 */
class PostgresPhase9SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_countries_table_exists_with_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('countries'));

        $columns = array_column(
            DB::select("SELECT column_name FROM information_schema.columns WHERE table_name = 'countries'"),
            'column_name'
        );

        foreach (['id', 'code', 'name', 'active', 'created_at', 'updated_at'] as $column) {
            $this->assertContains($column, $columns);
        }
    }

    public function test_countries_code_is_unique(): void
    {
        Country::firstOrCreate(['code' => 'AR'], ['name' => 'Argentina', 'active' => true]);

        $this->expectException(\Throwable::class);
        Country::create(['code' => 'AR', 'name' => 'Argentina II', 'active' => true]);
    }

    public function test_clients_address_country_is_nullable(): void
    {
        $nullability = DB::selectOne(
            "SELECT is_nullable FROM information_schema.columns WHERE table_name = 'clients' AND column_name = 'address_country'"
        );

        $this->assertSame('YES', $nullability->is_nullable);
    }

    public function test_create_client_without_country_does_not_502(): void
    {
        // Regresión F9-B: antes NOT NULL + NULL explícito → SQLSTATE[23502] → 502.
        $client = Client::factory()->create(['address_country' => null]);

        $this->assertNull($client->fresh()->address_country);
    }

    public function test_create_client_with_catalog_country_persists(): void
    {
        Country::firstOrCreate(['code' => 'AR'], ['name' => 'Argentina', 'active' => true]);

        $client = Client::factory()->create(['address_country' => 'AR']);

        $this->assertSame('AR', $client->fresh()->address_country);
    }

    public function test_country_seeder_is_idempotent(): void
    {
        (new CountrySeeder)->run();
        $first = Country::count();

        (new CountrySeeder)->run();

        $this->assertSame($first, Country::count());
        $this->assertNotNull(Country::where('code', 'AR')->first());
    }

    public function test_specialists_has_mobility_column_defaults_false(): void
    {
        $this->assertTrue(Schema::hasColumn('specialists', 'has_mobility'));

        $specialist = Specialist::factory()->create();

        $this->assertFalse($specialist->has_mobility);
    }

    public function test_specialists_mobility_persists_through_migrations(): void
    {
        $specialist = Specialist::factory()->create(['has_mobility' => true]);

        $this->assertTrue($specialist->fresh()->has_mobility);
    }
}
