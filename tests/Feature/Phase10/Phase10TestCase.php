<?php

namespace Tests\Feature\Phase10;

use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Base común de la Fase 10: módulos, permisos, secuencias y datos mínimos. */
abstract class Phase10TestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableModules([
            'dashboard', 'clients', 'equipment', 'services', 'inventory',
            'cases', 'tickets', 'requests', 'changes', 'sites', 'chat',
        ]);

        foreach (['TKT', 'REQ', 'CHG', 'SIT', 'CAS'] as $prefix) {
            DocumentSequence::firstOrCreate(['prefix' => $prefix], ['next_number' => 1]);
        }
    }

    protected function enableModules(array $keys): void
    {
        foreach ($keys as $index => $key) {
            Module::firstOrCreate(
                ['key' => $key],
                ['name' => ucfirst(str_replace('_', ' ', $key)), 'enabled' => true, 'sort_order' => $index + 1]
            );
        }
    }

    protected function userWith(array $permissions, string $roleName = 'operator', bool $exactRoleName = false): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Phase10 Org', 'active' => true]
        );

        // Los tests de riesgo alto necesitan el rol exacto `admin`; el resto usa
        // nombres únicos para no colisionar con otros usuarios del mismo test.
        $name = $exactRoleName ? $roleName : $roleName.'-'.bin2hex(random_bytes(4));
        $role = Role::firstOrCreate(
            ['name' => $name],
            ['description' => 'Phase10 test role']
        );

        foreach ($permissions as $name) {
            $permission = Permission::firstOrCreate(['name' => $name]);
            $role->permissions()->syncWithoutDetaching($permission->id);
        }

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'User '.substr($role->name, -8),
            'email' => $role->name.'-'.bin2hex(random_bytes(3)).'@example.com',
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

    private ?EquipmentType $equipmentType = null;

    protected function equipment(?Client $owner = null): Equipment
    {
        $this->equipmentType ??= EquipmentType::factory()->create();

        return Equipment::factory()->create([
            'equipment_type_id' => $this->equipmentType->id,
            'owner_client_id' => $owner?->id,
        ]);
    }

    protected function site(?Client $client = null): Site
    {
        return Site::create([
            'code' => DocumentSequence::generateFor('SIT'),
            'name' => 'Sede Centro',
            'client_id' => $client?->id,
            'active' => true,
        ]);
    }
}
