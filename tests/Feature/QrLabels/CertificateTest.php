<?php

namespace Tests\Feature\QrLabels;

use App\Enums\EquipmentStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Module;
use App\Services\EquipmentQrService;
use App\Services\SurveyCertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Certificado de relevamiento (#62): conteos por estado y PDF A4 válido.
 */
class CertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Module::firstOrCreate(['key' => 'equipment'], ['name' => 'Equipment', 'enabled' => true, 'sort_order' => 1]);
    }

    protected function equipmentWithQr(array $overrides = []): Equipment
    {
        $uniqName = 'Tipo Cert '.uniqid();
        $type = EquipmentType::factory()->create([
            'name' => $uniqName,
            'slug' => Str::slug($uniqName),
        ]);
        $equipment = Equipment::factory()->create(array_merge(['equipment_type_id' => $type->id], $overrides));
        app(EquipmentQrService::class)->ensure($equipment);

        return $equipment;
    }

    public function test_counts_are_consistent_by_status(): void
    {
        $client = Client::factory()->create();

        $this->equipmentWithQr(['owner_client_id' => $client->id, 'status' => EquipmentStatus::Active]);
        $this->equipmentWithQr(['owner_client_id' => $client->id, 'status' => EquipmentStatus::Active]);
        $this->equipmentWithQr(['owner_client_id' => $client->id, 'status' => EquipmentStatus::InMaintenance]);
        $this->equipmentWithQr(['owner_client_id' => $client->id, 'status' => EquipmentStatus::OutOfService]);
        $this->equipmentWithQr(['owner_client_id' => $client->id, 'status' => EquipmentStatus::Retired]);
        $this->equipmentWithQr(['owner_client_id' => $client->id, 'status' => EquipmentStatus::Sold]);

        $counts = app(SurveyCertificateService::class)->counts(
            Equipment::with('equipmentType')->where('owner_client_id', $client->id)->get()
        );

        $this->assertSame(2, $counts['activos']);
        $this->assertSame(2, $counts['con_problemas']);
        $this->assertSame(2, $counts['dados_de_baja']);
        $this->assertSame(6, $counts['total_relevados']);
    }

    public function test_generate_returns_valid_pdf(): void
    {
        $this->equipmentWithQr();
        $this->equipmentWithQr();

        $result = app(SurveyCertificateService::class)->generate('all', null, null, null);

        $this->assertArrayHasKey('pdf', $result);
        $this->assertSame(2, $result['total']);
        $this->assertStringStartsWith('%PDF', $result['pdf']);
    }
}
