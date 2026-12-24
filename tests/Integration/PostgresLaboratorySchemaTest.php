<?php

namespace Tests\Integration;

use App\Enums\LaboratoryEntryStatus;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\LaboratoryCredential;
use App\Models\LaboratoryEntry;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Suite de integración del módulo Laboratory contra PostgreSQL real (phpunit.integration.xml).
 * Valida restricciones de BD que solo PostgreSQL impone: UNIQUE de número, UNIQUE del puente
 * entrada↔equipo, CHECK de cantidad de accesorios y FKs.
 */
class PostgresLaboratorySchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DocumentSequence::firstOrCreate(
            ['prefix' => 'LAB'],
            ['next_number' => 1]
        );
    }

    private function equipment(): Equipment
    {
        $type = EquipmentType::factory()->create();

        return Equipment::factory()->create(['equipment_type_id' => $type->id]);
    }

    public function test_entry_number_is_unique_in_postgres(): void
    {
        $entry = LaboratoryEntry::factory()->create(['entry_datetime' => now()]);

        $this->expectException(QueryException::class);
        DB::table('laboratory_entries')->insert([
            'ulid' => (string) Str::ulid(),
            'number' => $entry->number,
            'client_id' => $entry->client_id,
            'status' => LaboratoryEntryStatus::Open->value,
            'entry_datetime' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_entry_equipment_pair_is_unique_in_postgres(): void
    {
        $entry = LaboratoryEntry::factory()->create(['entry_datetime' => now()]);
        $equipment = $this->equipment();

        $this->expectException(QueryException::class);
        DB::table('laboratory_entry_equipment')->insert([
            ['laboratory_entry_id' => $entry->id, 'equipment_id' => $equipment->id, 'condition_in' => 'A'],
            ['laboratory_entry_id' => $entry->id, 'equipment_id' => $equipment->id, 'condition_in' => 'B'],
        ]);
    }

    public function test_laboratory_entry_items_enforce_quantity_check(): void
    {
        $entry = LaboratoryEntry::factory()->create(['entry_datetime' => now()]);
        $rowId = DB::table('laboratory_entry_equipment')->insertGetId([
            'laboratory_entry_id' => $entry->id,
            'equipment_id' => $this->equipment()->id,
            'condition_in' => 'Ok',
        ]);

        $this->expectException(QueryException::class);
        DB::table('laboratory_entry_items')->insert([
            'laboratory_entry_equipment_id' => $rowId,
            'name' => 'Cable',
            'quantity' => 0,
        ]);
    }

    public function test_entry_equipment_requires_valid_entry(): void
    {
        $this->expectException(QueryException::class);
        DB::table('laboratory_entry_equipment')->insert([
            'laboratory_entry_id' => 999999,
            'equipment_id' => $this->equipment()->id,
            'condition_in' => 'Ok',
        ]);
    }

    public function test_laboratory_entry_items_require_valid_equipment_row(): void
    {
        $this->expectException(QueryException::class);
        DB::table('laboratory_entry_items')->insert([
            'laboratory_entry_equipment_id' => 999999,
            'name' => 'Cable',
            'quantity' => 1,
        ]);
    }

    public function test_laboratory_credentials_require_equipment(): void
    {
        $this->expectException(QueryException::class);
        DB::table('laboratory_credentials')->insert([
            'equipment_id' => 999999,
            'label' => 'X',
            'secret_encrypted' => 'y',
        ]);
    }

    public function test_laboratory_credentials_are_stored_encrypted_in_postgres(): void
    {
        $credential = LaboratoryCredential::create([
            'equipment_id' => $this->equipment()->id,
            'label' => 'Impresora',
            'username_encrypted' => 'admin',
            'secret_encrypted' => 'P4sswordSecreto',
        ]);

        $raw = DB::table('laboratory_credentials')->where('id', $credential->id)->value('secret_encrypted');
        $this->assertNotEquals('P4sswordSecreto', $raw);
        $this->assertNotNull($raw);
        $this->assertEquals('P4sswordSecreto', $credential->fresh()->secret_encrypted);
    }

    public function test_entry_does_not_need_to_be_touched_without_number(): void
    {
        // El número lo garantiza la app vía document_sequences; NOT NULL enforced.
        $entry = LaboratoryEntry::factory()->create(['entry_datetime' => now()]);
        $this->assertNotNull($entry->number);
        $this->assertStringStartsWith('LAB-', $entry->number);
    }
}
