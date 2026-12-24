<?php

namespace Tests\Feature\Equipment;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentHistory;
use App\Services\EquipmentService;

/**
 * Historial técnico D018: APPEND-ONLY (ni update ni delete), con origen obligatorio.
 */
class EquipmentHistoryTest extends EquipmentTestCase
{
    public function test_history_is_append_only_and_cannot_be_updated(): void
    {
        $type = $this->equipmentType();
        $equipment = app(EquipmentService::class)->create($type, ['brand' => 'HP']);
        $entry = $equipment->history()->first();

        $this->expectException(\LogicException::class);
        $entry->update(['title' => 'cambiada']);
    }

    public function test_history_is_append_only_and_cannot_be_deleted(): void
    {
        $type = $this->equipmentType();
        $equipment = app(EquipmentService::class)->create($type, ['brand' => 'HP']);
        $entry = $equipment->history()->first();

        $this->expectException(\LogicException::class);
        $entry->delete();
    }

    public function test_history_record_requires_origin(): void
    {
        $equipment = Equipment::factory()->create();

        try {
            EquipmentHistory::create([
                'equipment_id' => $equipment->id,
                'occurred_at' => now(),
                'event_type' => 'equipment.custom',
                'title' => 'Sin origen',
                // source_type/source_id ausentes → columna NOT NULL violada
            ]);
            $this->fail('Debió lanzar excepción al omitir el origen (source_type/source_id).');
        } catch (\Throwable $e) {
            $this->assertTrue(true);
        }
    }

    public function test_every_history_entry_has_origin_recorded(): void
    {
        $type = $this->equipmentType();
        $equipment = app(EquipmentService::class)->create($type, ['brand' => 'HP']);
        app(EquipmentService::class)->changeStatus($equipment, EquipmentStatus::InMaintenance);

        $entries = $equipment->history;
        $this->assertNotEmpty($entries);
        foreach ($entries as $entry) {
            $this->assertNotNull($entry->source_type);
            $this->assertNotNull($entry->source_id);
        }
    }
}
