<?php

namespace Tests\Feature\QrLabels;

use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Module;
use App\Models\Setting;
use App\Services\EquipmentQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ruta PÚBLICA /e/{token} (SECURITY.md QR, #8): sin autenticación, whitelist,
 * 404 deliberado para token inválido/revocado/anterior/equipo dado de baja.
 */
class PublicQrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Module::firstOrCreate(['key' => 'equipment'], ['name' => 'Equipment', 'enabled' => true, 'sort_order' => 1]);
    }

    protected function equipmentWithQr(): Equipment
    {
        $type = EquipmentType::factory()->create();
        $equipment = Equipment::factory()->create(['equipment_type_id' => $type->id]);

        $qr = app(EquipmentQrService::class)->ensure($equipment);

        return $equipment->load('qrIdentity');
    }

    public function test_public_equipment_route_works_without_auth(): void
    {
        $equipment = $this->equipmentWithQr();

        $this->get('/e/'.$equipment->qrIdentity->public_token)
            ->assertOk()
            ->assertSee($equipment->internal_code);
    }

    public function test_public_route_does_not_expose_internal_fields_by_default(): void
    {
        $equipment = $this->equipmentWithQr();

        $this->get('/e/'.$equipment->qrIdentity->public_token)
            ->assertOk()
            ->assertDontSee($equipment->serial_number);
    }

    public function test_public_route_404_for_unknown_token(): void
    {
        $this->get('/e/'.str_repeat('A', 43))->assertNotFound();
    }

    public function test_public_route_404_for_revoked_qr(): void
    {
        $equipment = $this->equipmentWithQr();
        $equipment->qrIdentity->update(['revoked_at' => now()]);

        $this->get('/e/'.$equipment->qrIdentity->public_token)->assertNotFound();
    }

    public function test_public_route_404_for_previous_token_after_rotation(): void
    {
        $equipment = $this->equipmentWithQr();
        $previous = $equipment->qrIdentity->public_token;
        app(EquipmentQrService::class)->rotate($equipment, null);

        $this->get('/e/'.$previous)->assertNotFound();
    }

    public function test_can_view_projects_whitelisted_fields_only(): void
    {
        $equipment = $this->equipmentWithQr();
        Setting::set('qr.public_fields', ['internal_code']);

        $this->get('/e/'.$equipment->qrIdentity->public_token)
            ->assertOk()
            ->assertSee($equipment->internal_code)
            ->assertDontSee($equipment->serial_number);
    }
}
