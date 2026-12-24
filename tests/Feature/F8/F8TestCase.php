<?php

namespace Tests\Feature\F8;

use App\Models\DocumentSequence;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Soporte común para los tests de Fase 8 (Dashboard / Reportes / Búsqueda / Notificaciones).
 * Patrón idéntico a FinanceTestCase (F2): módulos habilitados por test, usuarios con
 * permisos exactos (sin seeders) y secuencias de documentos garantizadas.
 */
abstract class F8TestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // ServiceService genera números OS- vía DocumentSequence (D017).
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
            'name' => 'Test User',
            'email' => $roleName.uniqid('', true).'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }
}
