<?php

namespace Tests\Integration;

use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Services\EquipmentService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F9-F — Restricciones de BD de la jerarquía de red en PostgreSQL (phpunit.integration.xml):
 * - CHECK (parent_id IS NULL OR parent_id <> id): bloquea el auto-vínculo directo.
 * - FK parent_id -> equipment.id (nullOnDelete): impide colgar de un equipo inexistente.
 * - Varios hijos comparten padre (control positivo).
 */
class PostgresTopologySchemaTest extends TestCase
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

    public function test_self_parent_check_is_enforced(): void
    {
        $type = $this->type();
        $eq = app(EquipmentService::class)->create($type, ['brand' => 'HP']);

        // UPDATE para que la FK pase (parent_id referencia la propia fila) y solo
        // se dispare el CHECK (parent_id <> id).
        $this->expectException(QueryException::class);
        DB::table('equipment')->where('id', $eq->id)->update(['parent_id' => $eq->id]);
    }

    public function test_parent_foreign_key_is_enforced(): void
    {
        $type = $this->type();

        $this->expectException(QueryException::class);
        DB::table('equipment')->insert([
            'internal_code' => 'EQ-FK-'.uniqid(),
            'parent_id' => 999999999,
            'equipment_type_id' => $type->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_multiple_children_may_share_a_parent(): void
    {
        $type = $this->type();
        $eq = app(EquipmentService::class)->create($type, ['brand' => 'HP']);

        $child = [
            'equipment_type_id' => $type->id,
            'parent_id' => $eq->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('equipment')->insert($child + ['internal_code' => 'EQ-CHILD-A-'.uniqid()]);
        DB::table('equipment')->insert($child + ['internal_code' => 'EQ-CHILD-B-'.uniqid()]);

        $this->assertSame(2, DB::table('equipment')->where('parent_id', $eq->id)->count());
    }
}
