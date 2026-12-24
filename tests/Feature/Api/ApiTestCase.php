<?php

namespace Tests\Feature\Api;

use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Soporte común de los tests de la API v1 (Fase 8, #38, D029). Sanctum::actingAs para
 * las rutas protegidas; los módulos y permisos por test se configuran explícitamente
 * (los seeders no corren en tests con RefreshDatabase).
 */
abstract class ApiTestCase extends TestCase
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
            ['tax_id' => '20-87654321-9'],
            ['name' => 'Api Org', 'active' => true]
        );

        // Rol único SEGURO por llamada (random_bytes, no time-based): dos usuarios
        // del mismo test nunca comparten rol ni sus permisos.
        $uniqueRole = $roleName.'-'.bin2hex(random_bytes(5));
        $role = Role::firstOrCreate(['name' => $uniqueRole], ['description' => "Role {$uniqueRole}"]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName]);
            $role->permissions()->syncWithoutDetaching($permission->id);
        }

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Api User',
            'email' => $roleName.uniqid('', true).'@api.example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    protected function actingAsApiUser(User $user): static
    {
        Sanctum::actingAs($user, ['*']);

        return $this;
    }
}
