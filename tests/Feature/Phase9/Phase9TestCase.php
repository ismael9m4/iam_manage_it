<?php

namespace Tests\Feature\Phase9;

use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Soporte común para los tests de Fase 9 (F9-B Client/Country, F9-D Specialist/Mobility).
 * Patrón idéntico a F8TestCase: módulos habilitados por test, usuarios con permisos exactos
 * (sin seeders). Los catálogos (countries) se siembran manualmente en cada test.
 */
abstract class Phase9TestCase extends TestCase
{
    use RefreshDatabase;

    protected function enableModules(array $keys): void
    {
        foreach ($keys as $index => $key) {
            Module::firstOrCreate(
                ['key' => $key],
                ['name' => ucfirst(str_replace('_', ' ', $key)), 'enabled' => true, 'sort_order' => $index + 1]
            );
        }
    }

    protected function userWith(array $permissions, string $roleName = 'operator'): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true]
        );

        $uniqueRole = $roleName.'-'.bin2hex(random_bytes(5));
        $role = Role::firstOrCreate(['name' => $uniqueRole], ['description' => "Role {$uniqueRole}"]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName]);
            $role->permissions()->syncWithoutDetaching($permission->id);
        }

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Test User',
            'email' => $roleName.uniqid('', true).'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }
}
