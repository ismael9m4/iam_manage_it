<?php

namespace Tests\Feature\QrLabels;

use App\Enums\ServicePriority;
use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Service;
use App\Models\User;
use App\Services\EquipmentQrService;
use App\Services\GuaranteeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Garantías (#54–#58, DOMAIN.md §83–85, D021): creación exige servicio finalizado,
 * end_date calculado y almacenado, derivadas por fecha y anulación auditada.
 */
class GuaranteeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['equipment', 'services', 'qr_labels', 'guarantees'] as $i => $k) {
            Module::firstOrCreate(['key' => $k], ['name' => ucfirst($k), 'enabled' => true, 'sort_order' => $i + 1]);
        }
        DocumentSequence::firstOrCreate(['prefix' => 'EQ'], ['next_number' => 1]);
        DocumentSequence::firstOrCreate(['prefix' => 'OS'], ['next_number' => 1]);
    }

    protected function service(array $overrides = []): Service
    {
        $client = Client::factory()->create();
        $type = EquipmentType::factory()->create();
        $equipment = Equipment::factory()->create(['equipment_type_id' => $type->id]);
        app(EquipmentQrService::class)->ensure($equipment);

        $service = Service::create(array_merge([
            'number' => 'OS-'.str_pad((string) mt_rand(1, 9999999), 7, '0', STR_PAD_LEFT),
            'client_id' => $client->id,
            'service_type' => ServiceType::Corrective,
            'priority' => ServicePriority::Normal,
            'status' => ServiceStatus::Finished,
            'requested_at' => now()->subDays(2),
            'problem_description' => 'Test',
            'work_performed' => 'Trabajo realizado',
            'finished_at' => now()->subDay(),
        ], $overrides));
        $service->equipment()->attach($equipment->id);

        return $service;
    }

    public function test_create_requires_finished_service(): void
    {
        $service = $this->service(['status' => ServiceStatus::InProgress]);

        $this->expectException(InvalidArgumentException::class);
        app(GuaranteeService::class)->create($service, 90, 'days', null);
    }

    public function test_create_computes_and_stores_end_date(): void
    {
        $service = $this->service();

        $guarantee = app(GuaranteeService::class)->create($service, 90, 'days', null);

        $this->assertSame('active', $guarantee->status);
        $this->assertNotNull($guarantee->end_date);
        $this->assertTrue($guarantee->end_date->isSameDay($service->finished_at->copy()->addDays(90)));
        $this->assertTrue($guarantee->end_date->greaterThanOrEqualTo($guarantee->start_date));
    }

    public function test_derived_states_by_date(): void
    {
        $service = $this->service();

        $active = app(GuaranteeService::class)->create($service, 365, 'days', null);
        $this->assertFalse($active->isExpired());
        $this->assertFalse($active->isExpiring(60));

        $expired = app(GuaranteeService::class)->create($service, 1, 'days', null);
        $expired->update(['start_date' => now()->subDays(10)->toDateString(), 'end_date' => now()->subDays(9)->toDateString()]);
        $this->assertTrue($expired->refresh()->isExpired());
    }

    public function test_annul_requires_reason_and_audits(): void
    {
        $user = $this->makeUser();
        $service = $this->service();
        $guarantee = app(GuaranteeService::class)->create($service, 90, 'days', $user);

        app(GuaranteeService::class)->annul($guarantee, 'Error en la fecha', $user);

        $this->assertSame('annulled', $guarantee->refresh()->status);
        $this->assertSame('Error en la fecha', $guarantee->annulled_reason);
        $this->assertDatabaseHas('audit_logs', ['action' => 'guarantees.annul', 'subject_id' => $guarantee->id]);
    }

    protected function makeUser(): User
    {
        $org = Organization::firstOrCreate(['tax_id' => '20-12345678-9'], ['name' => 'Test', 'active' => true]);

        return User::create([
            'organization_id' => $org->id,
            'name' => 'Tester',
            'email' => 't'.uniqid().'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
    }
}
