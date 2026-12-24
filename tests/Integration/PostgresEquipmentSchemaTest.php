<?php

namespace Tests\Integration;

use App\Enums\AttributeDataType;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentAttributeDefinition;
use App\Models\EquipmentType;
use App\Models\QrIdentity;
use App\Services\EquipmentQrService;
use App\Services\EquipmentService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Suite de integración del módulo Equipment contra PostgreSQL real (phpunit.integration.xml).
 * Valida restricciones de BD que solo PostgreSQL impone (UNIQUE compuestos, FK, NOT NULL).
 */
class PostgresEquipmentSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DocumentSequence::firstOrCreate(
            ['prefix' => 'EQ'],
            ['next_number' => 1]
        );
    }

    private function type(): EquipmentType
    {
        return EquipmentType::factory()->create();
    }

    public function test_internal_code_is_unique_in_postgres(): void
    {
        $type = $this->type();
        $eq = app(EquipmentService::class)->create($type, ['brand' => 'HP']);

        $this->expectException(QueryException::class);
        DB::table('equipment')->insert([
            'internal_code' => $eq->internal_code,
            'equipment_type_id' => $type->id,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_attribute_value_unique_per_equipment_and_definition(): void
    {
        $type = $this->type();
        $eq = app(EquipmentService::class)->create($type, ['brand' => 'HP']);

        $definition = EquipmentAttributeDefinition::create([
            'equipment_type_id' => $type->id,
            'key' => 'serial',
            'label' => 'Serial',
            'data_type' => AttributeDataType::String->value,
        ]);

        DB::table('equipment_attribute_values')->insert([
            'equipment_id' => $eq->id,
            'definition_id' => $definition->id,
            'value_text' => 'A',
        ]);

        $this->expectException(QueryException::class);
        DB::table('equipment_attribute_values')->insert([
            'equipment_id' => $eq->id,
            'definition_id' => $definition->id,
            'value_text' => 'B',
        ]);
    }

    public function test_qr_identity_unique_per_equipment(): void
    {
        $eq = Equipment::factory()->create();

        $qr = app(EquipmentQrService::class)->ensure($eq);

        $this->expectException(QueryException::class);
        QrIdentity::insert([
            'equipment_id' => $eq->id,
            'public_token' => 'x', // inválido en longitud, pero el UNIQUE(equipment_id) se evalúa antes
            'url_path' => '/e/x',
            'created_at' => now(),
        ]);
    }

    public function test_qr_public_token_is_unique(): void
    {
        // Reutilizamos un único tipo de equipo para ambas piezas (evita colisión de
        // nombres fijos de EquipmentTypeFactory en el mismo test).
        $type = $this->type();
        $eq = Equipment::factory()->create(['equipment_type_id' => $type->id]);
        $token = app(EquipmentQrService::class)->token();

        QrIdentity::insert([
            'equipment_id' => $eq->id,
            'public_token' => $token,
            'url_path' => '/e/'.$token,
            'created_at' => now(),
        ]);

        // Un segundo equipo no puede reutilizar el mismo token opaco.
        $other = Equipment::factory()->create(['equipment_type_id' => $type->id]);

        $this->expectException(QueryException::class);
        QrIdentity::insert([
            'equipment_id' => $other->id,
            'public_token' => $token,
            'url_path' => '/e/'.$token,
            'created_at' => now(),
        ]);
    }

    public function test_history_requires_origin_source(): void
    {
        $eq = Equipment::factory()->create();

        $this->expectException(QueryException::class);
        DB::table('equipment_history')->insert([
            'equipment_id' => $eq->id,
            'occurred_at' => now(),
            'event_type' => 'equipment.custom',
            'title' => 'Sin origen',
            // source_type/source_id omitidos → NOT NULL violado en PG
        ]);
    }

    public function test_attribute_value_foreign_keys_are_enforced(): void
    {
        $eq = Equipment::factory()->create();

        $this->expectException(QueryException::class);
        DB::table('equipment_attribute_values')->insert([
            'equipment_id' => $eq->id,
            'definition_id' => 999999,
            'value_text' => 'A',
        ]);
    }
}
