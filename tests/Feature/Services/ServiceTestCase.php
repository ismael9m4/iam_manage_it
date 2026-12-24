<?php

namespace Tests\Feature\Services;

use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ServiceTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['services', 'specialists', 'appointments']);

        // ServiceService genera códigos OS- vía DocumentSequence (D017). RefreshDatabase no
        // corre seeders, así que se garantiza la fila de secuencia OS.
        DocumentSequence::firstOrCreate(
            ['prefix' => 'OS'],
            ['next_number' => 1]
        );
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

    protected function specialist(array $overrides = []): Specialist
    {
        return Specialist::factory()->create($overrides);
    }

    protected function equipment(?Client $owner = null): Equipment
    {
        $type = EquipmentType::factory()->create();

        return Equipment::factory()->create([
            'equipment_type_id' => $type->id,
            'owner_client_id' => $owner?->id,
        ]);
    }

    protected function service(array $overrides = []): Service
    {
        return Service::factory()->create($overrides);
    }

    protected function createServiceViaHttp(User $user, array $payload): Service
    {
        $response = $this->actingAs($user)
            ->post(route('services.store'), $payload);

        $service = Service::latest('id')->firstOrFail();

        // Alta completa (#10): tras crear se redirige al detalle del servicio.
        $response->assertRedirect(route('services.show', $service));

        return $service;
    }
}
