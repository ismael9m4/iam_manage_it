<?php

namespace Tests\Feature\Equipment;

use App\Models\Client;
use App\Models\Equipment;
use App\Services\EquipmentService;

/**
 * Dimensiones separadas (D020/D024): propietario y ubicación son cambios independientes
 * con historial y auditoría propios.
 */
class EquipmentOwnershipLocationTest extends EquipmentTestCase
{
    public function test_transfer_ownership_changes_owner_and_records_history(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->create();
        $user = $this->userWith(['equipment.update']);

        app(EquipmentService::class)->transferOwnership($equipment, $client, 'Compra', $user);

        $this->assertSame($client->id, $equipment->fresh()->owner_client_id);
        $this->assertDatabaseHas('equipment_history', [
            'equipment_id' => $equipment->id,
            'event_type' => 'equipment.owner_changed',
        ]);
    }

    public function test_transfer_ownership_does_not_touch_location(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->create(['location_description' => 'Recepción']);

        app(EquipmentService::class)->transferOwnership($equipment, $client, null);

        $this->assertSame('Recepción', $equipment->fresh()->location_description);
    }

    public function test_change_location_records_history(): void
    {
        $equipment = Equipment::factory()->create(['location_description' => 'Recepción']);
        $user = $this->userWith(['equipment.update']);

        app(EquipmentService::class)->changeLocation($equipment, 'Laboratorio', 'Mudanza', $user);

        $this->assertSame('Laboratorio', $equipment->fresh()->location_description);
        $this->assertDatabaseHas('equipment_history', [
            'equipment_id' => $equipment->id,
            'event_type' => 'equipment.location_changed',
        ]);
    }

    public function test_change_location_does_not_touch_owner(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->create(['owner_client_id' => $client->id]);

        app(EquipmentService::class)->changeLocation($equipment, 'Taller', null);

        $this->assertSame($client->id, $equipment->fresh()->owner_client_id);
    }
}
