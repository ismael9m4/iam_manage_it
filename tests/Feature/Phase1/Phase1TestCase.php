<?php

namespace Tests\Feature\Phase1;

use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class Phase1TestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * Crea filas de módulo habilitadas (los Feature tests no corren seeders).
     */
    protected function enableModules(array $keys): void
    {
        foreach ($keys as $index => $key) {
            Module::firstOrCreate(
                ['key' => $key],
                ['name' => ucfirst($key), 'enabled' => true, 'sort_order' => $index + 1]
            );
        }
    }

    /**
     * Usuario con un rol que tiene los permisos indicados.
     * El middleware `permission:{module}.{action}` usa hasPermissionTo (no Gate::before),
     * por lo que los permisos deben estar realmente otorgados.
     */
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
            'email' => $roleName.'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }
}
