<?php

namespace Tests\Feature\F9A;

use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\Fase9APermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Soporte común para los tests de Fase 9-A (Users / Administration / Settings).
 * Patrón idéntico a Phase9TestCase/F8TestCase: módulos habilitados por test,
 * usuarios con permisos exactos (sin seeders) y helpers para roles y super_admin.
 */
abstract class F9ATestCase extends TestCase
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

    protected function org(): Organization
    {
        return Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true]
        );
    }

    protected function role(string $name): Role
    {
        return Role::firstOrCreate(['name' => $name], ['description' => "Role {$name}"]);
    }

    protected function userWith(array $permissions, string $roleName = 'operator'): User
    {
        $uniqueRole = $roleName.'-'.bin2hex(random_bytes(5));
        $role = $this->role($uniqueRole);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName]);
            $role->permissions()->syncWithoutDetaching($permission->id);
        }

        $user = User::create([
            'organization_id' => $this->org()->id,
            'name' => 'Test User',
            'email' => $roleName.uniqid('', true).'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    /**
     * Usuario con el rol REAL super_admin (sin random): habilita el bypass de Gate::before.
     *
     * Nota: el middleware `permission:` NO tiene bypass, por lo que hay que sembrar
     * los permisos canónicos (RolePermissionSeeder + Fase9APermissionSeeder) para
     * que super_admin tenga filas de permiso reales, de lo contrario las rutas
     * protegidas por middleware devolverían 403.
     */
    protected function superAdmin(?string $email = null): User
    {
        (new RolePermissionSeeder)->run();
        (new Fase9APermissionSeeder)->run();

        $user = User::create([
            'organization_id' => $this->org()->id,
            'name' => 'Super Admin',
            'email' => $email ?? 'super-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($this->role('super_admin'));

        return $user;
    }

    /**
     * Usuario con rol super_admin + otros activos del mismo rol (para reglas de lockout).
     */
    protected function activeSuperAdmins(): int
    {
        return User::query()
            ->where('active', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))
            ->count();
    }
}
