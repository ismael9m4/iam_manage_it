<?php

namespace Tests\Feature\Equipment;

use App\Services\EquipmentQrService;
use App\Services\EquipmentService;

/**
 * Identidad QR (D007/D017): 1—1 por equipo, token opaco, rotación auditable.
 */
class EquipmentQrTest extends EquipmentTestCase
{
    public function test_token_length_is_43_and_valid_base64url(): void
    {
        $svc = app(EquipmentQrService::class);
        $token = $svc->token();

        $this->assertSame(43, strlen($token));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+$/', $token);
    }

    public function test_create_generates_qr_identity_one_to_one(): void
    {
        $type = $this->equipmentType();
        $equipment = app(EquipmentService::class)->create($type, ['brand' => 'HP']);

        $qr = $equipment->qrIdentity;
        $this->assertNotNull($qr);
        $this->assertSame(43, strlen($qr->public_token));
        $this->assertStringStartsWith('/e/', $qr->url_path);
        $this->assertSame($equipment->id, $qr->equipment_id);
    }

    public function test_token_is_opaque_and_never_contains_internal_code(): void
    {
        $type = $this->equipmentType();
        $equipment = app(EquipmentService::class)->create($type, ['brand' => 'HP']);

        $this->assertStringNotContainsString($equipment->internal_code, $equipment->qrIdentity->public_token);
    }

    public function test_rotate_generates_new_token_and_preserves_previous(): void
    {
        $type = $this->equipmentType();
        $equipment = app(EquipmentService::class)->create($type, ['brand' => 'HP']);
        $original = $equipment->qrIdentity->public_token;

        app(EquipmentQrService::class)->rotate($equipment);

        $rotated = $equipment->qrIdentity->refresh();
        $this->assertNotSame($original, $rotated->public_token);
        $this->assertSame($original, $rotated->previous_token);
        $this->assertNotNull($rotated->rotated_at);
    }

    public function test_rotate_records_history_event(): void
    {
        $type = $this->equipmentType();
        $equipment = app(EquipmentService::class)->create($type, ['brand' => 'HP']);

        app(EquipmentQrService::class)->rotate($equipment);

        $this->assertDatabaseHas('equipment_history', [
            'equipment_id' => $equipment->id,
            'event_type' => 'equipment.qr.rotated',
        ]);
    }

    public function test_ensure_is_idempotent(): void
    {
        $type = $this->equipmentType();
        $equipment = app(EquipmentService::class)->create($type, ['brand' => 'HP']);

        $svc = app(EquipmentQrService::class);
        $first = $svc->ensure($equipment);
        $second = $svc->ensure($equipment);

        $this->assertEquals($first->id, $second->id);
        $this->assertSame(1, $equipment->qrIdentity()->count());
    }
}
