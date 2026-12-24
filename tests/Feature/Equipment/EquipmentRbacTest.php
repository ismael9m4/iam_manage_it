<?php

namespace Tests\Feature\Equipment;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Services\EquipmentService;

/**
 * RBAC y seguridad por HTTP (§17/§21-Security): el middleware permission usa hasPermissionTo
 * (sin bypass de super_admin), por lo que un usuario sin el permiso recibe 403.
 */
class EquipmentRbacTest extends EquipmentTestCase
{
    private function createEquipment(): Equipment
    {
        return app(EquipmentService::class)->create($this->equipmentType(), ['brand' => 'HP']);
    }

    public function test_index_forbidden_without_view(): void
    {
        $user = $this->userWith(['clients.view']);

        $this->actingAs($user)->get(route('equipment.index'))->assertForbidden();
    }

    public function test_store_forbidden_without_create(): void
    {
        $user = $this->userWith(['equipment.view']);

        $this->actingAs($user)
            ->post(route('equipment.store'), ['equipment_type_id' => $this->equipmentType()->id])
            ->assertForbidden();
    }

    public function test_store_allowed_with_create(): void
    {
        $user = $this->userWith(['equipment.view', 'equipment.create']);

        $this->actingAs($user)
            ->post(route('equipment.store'), ['equipment_type_id' => $this->equipmentType()->id])
            ->assertRedirect();
    }

    public function test_show_forbidden_without_view(): void
    {
        $equipment = $this->createEquipment();
        $user = $this->userWith(['clients.view']);

        $this->actingAs($user)->get(route('equipment.show', $equipment))->assertForbidden();
    }

    public function test_update_forbidden_without_update(): void
    {
        $equipment = $this->createEquipment();
        $user = $this->userWith(['equipment.view']);

        $this->actingAs($user)
            ->put(route('equipment.update', $equipment), ['equipment_type_id' => $equipment->equipment_type_id])
            ->assertForbidden();
    }

    public function test_operational_status_change_allowed_with_update(): void
    {
        $equipment = $this->createEquipment();
        $user = $this->userWith(['equipment.view', 'equipment.update']);

        $this->actingAs($user)
            ->patch(route('equipment.status', $equipment), ['status' => 'in_maintenance', 'reason' => null])
            ->assertRedirect();

        $this->assertSame('in_maintenance', $equipment->fresh()->status->value);
    }

    public function test_terminal_status_change_forbidden_without_retire(): void
    {
        $equipment = $this->createEquipment();
        // Tiene equipment.update pero NO equipment.retire → 403 al intentar vender.
        $user = $this->userWith(['equipment.view', 'equipment.update']);

        $this->actingAs($user)
            ->patch(route('equipment.status', $equipment), ['status' => 'sold', 'reason' => 'Venta'])
            ->assertForbidden();
    }

    public function test_terminal_status_change_allowed_with_retire(): void
    {
        $equipment = $this->createEquipment();
        $user = $this->userWith(['equipment.view', 'equipment.update', 'equipment.retire']);

        $this->actingAs($user)
            ->patch(route('equipment.status', $equipment), ['status' => 'sold', 'reason' => 'Venta'])
            ->assertRedirect();

        $this->assertSame('sold', $equipment->fresh()->status->value);
    }

    public function test_reversal_from_terminal_forbidden_without_retire(): void
    {
        $equipment = $this->createEquipment();
        app(EquipmentService::class)->changeStatus($equipment, EquipmentStatus::Retired, 'Baja');

        $user = $this->userWith(['equipment.view', 'equipment.update']);

        $this->actingAs($user)
            ->patch(route('equipment.status', $equipment), ['status' => 'active', 'reason' => 'Reversión'])
            ->assertForbidden();
    }

    public function test_destroy_forbidden_without_delete(): void
    {
        $equipment = $this->createEquipment();
        $user = $this->userWith(['equipment.view']);

        $this->actingAs($user)->delete(route('equipment.destroy', $equipment))->assertForbidden();
    }

    public function test_idor_other_equipment_requires_view(): void
    {
        // Reutilizamos un único tipo (evita colisión de nombres/slug fijos de EquipmentTypeFactory
        // dentro del mismo test — mismo flake preexistente de PlanCrudTest).
        $type = $this->equipmentType();
        Equipment::factory()->create(['equipment_type_id' => $type->id]);
        $other = Equipment::factory()->create(['equipment_type_id' => $type->id]);

        $user = $this->userWith(['clients.view']); // sin equipment.view

        $this->actingAs($user)->get(route('equipment.show', $other))->assertForbidden();
    }
}
