<?php

namespace Tests\Feature\Phase1;

use App\Models\Equipment;
use App\Models\EquipmentAttributeDefinition;
use App\Models\EquipmentType;
use App\Models\Plan;

/**
 * POST-F9 #5: CRUD de Tipos de equipo.
 * El CRUD ya existía (vistas + rutas bajo afiliaciones); se completa el guard de
 * destroy: además de plan_items, se protege contra equipos registrados (FK restrict
 * -> 500 si no se controla) y definiciones ATS (cascade). Baja alternativa: active=false.
 */
class EquipmentTypeCorrectionTest extends Phase1TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['affiliations', 'equipment']);
    }

    public function test_index_lists_types(): void
    {
        EquipmentType::factory()->create(['name' => 'Impresora Láser']);
        $user = $this->userWith(['affiliations.view']);

        $this->actingAs($user)->get(route('affiliations.equipment-types.index'))
            ->assertOk()
            ->assertSee('Impresora Láser');
    }

    public function test_store_creates_type_with_unique_name(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.create']);

        $this->actingAs($user)
            ->post(route('affiliations.equipment-types.store'), ['name' => 'Multifunción'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('equipment_types', ['name' => 'Multifunción']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'affiliations.equipment_type.created',
            'module' => 'affiliations',
        ]);
    }

    public function test_store_duplicate_name_is_rejected(): void
    {
        EquipmentType::factory()->create(['name' => 'Duplicado']);
        $user = $this->userWith(['affiliations.view', 'affiliations.create']);

        $this->actingAs($user)
            ->post(route('affiliations.equipment-types.store'), ['name' => 'Duplicado'])
            ->assertSessionHasErrors('name');
    }

    public function test_update_changes_name(): void
    {
        $type = EquipmentType::factory()->create(['name' => 'Viejo']);
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);

        $this->actingAs($user)
            ->put(route('affiliations.equipment-types.update', $type), ['name' => 'Nuevo'])
            ->assertRedirect();

        $this->assertDatabaseHas('equipment_types', ['id' => $type->id, 'name' => 'Nuevo']);
    }

    public function test_destroy_allowed_when_unused(): void
    {
        $type = EquipmentType::factory()->create();
        $user = $this->userWith(['affiliations.view', 'affiliations.delete']);

        $this->actingAs($user)
            ->delete(route('affiliations.equipment-types.destroy', $type))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('equipment_types', ['id' => $type->id]);
    }

    public function test_destroy_blocked_when_used_by_plan(): void
    {
        $type = EquipmentType::factory()->create();
        $plan = Plan::factory()->create();
        $plan->items()->create(['equipment_type_id' => $type->id, 'quantity' => 1]);

        $user = $this->userWith(['affiliations.view', 'affiliations.delete']);

        $this->actingAs($user)
            ->delete(route('affiliations.equipment-types.destroy', $type))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('equipment_types', ['id' => $type->id]);
    }

    public function test_destroy_blocked_when_equipment_exists(): void
    {
        $type = EquipmentType::factory()->create();
        Equipment::factory()->create(['equipment_type_id' => $type->id]);

        $user = $this->userWith(['affiliations.view', 'affiliations.delete']);

        $this->actingAs($user)
            ->delete(route('affiliations.equipment-types.destroy', $type))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('equipment_types', ['id' => $type->id]);
    }

    public function test_destroy_blocked_when_attribute_definitions_exist(): void
    {
        $type = EquipmentType::factory()->create();
        EquipmentAttributeDefinition::create([
            'equipment_type_id' => $type->id,
            'key' => 'potencia',
            'label' => 'Potencia',
            'data_type' => 'string',
        ]);

        $user = $this->userWith(['affiliations.view', 'affiliations.delete']);

        $this->actingAs($user)
            ->delete(route('affiliations.equipment-types.destroy', $type))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('equipment_types', ['id' => $type->id]);
    }

    public function test_destroy_requires_delete_permission(): void
    {
        $type = EquipmentType::factory()->create();
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);

        $this->actingAs($user)
            ->delete(route('affiliations.equipment-types.destroy', $type))
            ->assertForbidden();
    }
}
