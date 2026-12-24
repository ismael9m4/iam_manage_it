<?php

namespace Tests\Feature\QrLabels;

use App\Enums\ServicePriority;
use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Guarantee;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Services\EquipmentQrService;
use App\Services\GuaranteeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class QrLabelsTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['equipment', 'services', 'qr_labels', 'guarantees']);

        DocumentSequence::firstOrCreate(['prefix' => 'EQ'], ['next_number' => 1]);
        DocumentSequence::firstOrCreate(['prefix' => 'OS'], ['next_number' => 1]);
    }

    protected function enableModules(array $keys): void
    {
        foreach ($keys as $index => $key) {
            Module::firstOrCreate(
                ['key' => $key],
                ['name' => ucfirst($key), 'enabled' => true, 'sort_order' => $index + 1]
            );
        }
    }

    protected function userWith(array $permissions, string $roleName = 'operator'): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true]
        );

        $role = Role::firstOrCreate(['name' => $roleName], ['description' => "Role {$roleName}"]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName]);
            $role->permissions()->syncWithoutDetaching($permission->id);
        }

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Test User',
            'email' => $roleName.uniqid().'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    protected function client(): Client
    {
        return Client::factory()->create();
    }

    protected function equipmentType(): EquipmentType
    {
        $name = 'Tipo '.Str::uuid();

        return EquipmentType::factory()->create(['name' => $name, 'slug' => Str::slug($name)]);
    }

    protected function equipment(?Client $owner = null): Equipment
    {
        $type = $this->equipmentType();

        $equipment = Equipment::factory()->create([
            'equipment_type_id' => $type->id,
            'owner_client_id' => $owner?->id,
        ]);

        app(EquipmentQrService::class)->ensure($equipment);

        return $equipment->refresh();
    }

    /**
     * Servicio FINALIZADO listo para otorgar garantía (#54).
     */
    protected function finishedService(?Client $owner = null, ?Equipment $linked = null): Service
    {
        $owner ??= $this->client();

        $service = Service::create([
            'number' => 'OS-'.DocumentSequence::generateFor('OS'),
            'client_id' => $owner->id,
            'service_type' => ServiceType::Corrective,
            'priority' => ServicePriority::Normal,
            'status' => ServiceStatus::Finished,
            'requested_at' => now()->subDays(2),
            'problem_description' => 'Prueba',
            'work_performed' => 'Trabajo realizado',
            'finished_at' => now()->subDay(),
            'summary_for_history' => 'Resumen de prueba',
        ]);

        $equipment = $linked ?? $this->equipment($owner);
        $service->equipment()->attach($equipment->id);

        return $service->refresh();
    }

    protected function guarantee(Service $service): Guarantee
    {
        return app(GuaranteeService::class)->create($service, 90, 'days', null);
    }
}
