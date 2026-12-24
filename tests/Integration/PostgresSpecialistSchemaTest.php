<?php

namespace Tests\Integration;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Suite de integración contra PostgreSQL real (phpunit.integration.xml).
 * Valida la restricción de contacto del técnico (POST-F9 #6):
 * - CHECK specialists_contact_check: phone O mobile no nulos.
 * - first_name NOT NULL a nivel BD.
 * (SQLite no impone estas restricciones; la protección allí es de aplicación.)
 */
class PostgresSpecialistSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function insertSpecialist(array $overrides = []): int
    {
        return DB::table('specialists')->insertGetId(array_merge([
            'ulid' => Str::ulid()->toString(),
            'first_name' => 'Juan',
            'last_name' => 'Pérez',
            'phone' => '+5491100000000',
            'mobile' => null,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_specialist_without_contact_violates_check(): void
    {
        $this->expectException(QueryException::class);

        $this->insertSpecialist(['phone' => null, 'mobile' => null]);
    }

    public function test_specialist_with_phone_only_is_allowed(): void
    {
        $id = $this->insertSpecialist(['phone' => '+5491100000000', 'mobile' => null]);

        $this->assertDatabaseHas('specialists', ['id' => $id, 'phone' => '+5491100000000']);
    }

    public function test_specialist_with_mobile_only_is_allowed(): void
    {
        $id = $this->insertSpecialist(['phone' => null, 'mobile' => '+5491111111111']);

        $this->assertDatabaseHas('specialists', ['id' => $id, 'mobile' => '+5491111111111']);
    }

    public function test_specialist_requires_first_name_at_db_level(): void
    {
        $this->expectException(QueryException::class);

        $this->insertSpecialist(['first_name' => null]);
    }
}
