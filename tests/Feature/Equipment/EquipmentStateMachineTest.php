<?php

namespace Tests\Feature\Equipment;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentHistory;
use App\Services\EquipmentService;

/**
 * Máquina de estados Equipment.status (STATE-MACHINES.md): transiciones operativas vs terminales,
 * requisito de motivo en bajas/reversiones, y trazabilidad (historial + auditoría).
 */
class EquipmentStateMachineTest extends EquipmentTestCase
{
    private function service(): EquipmentService
    {
        return app(EquipmentService::class);
    }

    public function test_active_to_in_maintenance_is_operational_and_needs_no_reason(): void
    {
        $equipment = Equipment::factory()->create(['status' => EquipmentStatus::Active]);

        $this->service()->changeStatus($equipment, EquipmentStatus::InMaintenance, null);

        $this->assertSame(EquipmentStatus::InMaintenance, $equipment->fresh()->status);
        $this->assertDatabaseHas('equipment_history', [
            'equipment_id' => $equipment->id,
            'event_type' => 'equipment.status_changed',
        ]);
    }

    public function test_terminal_transition_requires_reason(): void
    {
        $equipment = Equipment::factory()->create(['status' => EquipmentStatus::Active]);

        $this->expectException(\LogicException::class);
        $this->service()->changeStatus($equipment, EquipmentStatus::Retired);
    }

    public function test_terminal_transition_with_reason_records_status_and_history(): void
    {
        $equipment = Equipment::factory()->create(['status' => EquipmentStatus::Active]);
        $user = $this->userWith(['equipment.retire']);

        $this->service()->changeStatus($equipment, EquipmentStatus::Sold, 'Venta al contado', $user);

        $this->assertSame(EquipmentStatus::Sold, $equipment->fresh()->status);
        $entry = $equipment->history()->latest('id')->first();
        $this->assertSame('equipment.status_changed', $entry->event_type);
        $this->assertSame('sold', $entry->metadata['to_status']);
        $this->assertSame('Venta al contado', $entry->metadata['reason']);
    }

    public function test_terminal_to_terminal_transition_is_invalid(): void
    {
        $equipment = Equipment::factory()->create(['status' => EquipmentStatus::Retired]);

        $this->expectException(\LogicException::class);
        $this->service()->changeStatus($equipment, EquipmentStatus::Sold, 'Cambio de estado');
    }

    public function test_reversal_from_terminal_requires_reason(): void
    {
        $equipment = Equipment::factory()->create(['status' => EquipmentStatus::Retired]);

        // Reversión (retired → active): NO se permite sin motivo (operación de retiro).
        $this->expectException(\LogicException::class);
        $this->service()->changeStatus($equipment, EquipmentStatus::Active, null);
    }

    public function test_reversal_from_terminal_with_reason_is_allowed(): void
    {
        $equipment = Equipment::factory()->create(['status' => EquipmentStatus::Lost]);

        $this->service()->changeStatus($equipment, EquipmentStatus::Active, 'Equipo recuperado');

        $this->assertSame(EquipmentStatus::Active, $equipment->fresh()->status);
    }

    public function test_same_status_is_noop(): void
    {
        $equipment = Equipment::factory()->create(['status' => EquipmentStatus::InMaintenance]);

        $this->service()->changeStatus($equipment, EquipmentStatus::InMaintenance, null);

        $this->assertSame(0, EquipmentHistory::count());
    }
}
