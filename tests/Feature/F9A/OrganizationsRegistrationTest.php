<?php

namespace Tests\Feature\F9A;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RolePermissionSeeder;

/**
 * Fase 9-A Organizations (D039): regresión del registro del módulo.
 * Antes la ruta/gate existían pero el módulo no se registraba en ModuleSeeder
 * ni sus permisos en RolePermissionSeeder -> 403 latente para todos.
 */
class OrganizationsRegistrationTest extends F9ATestCase
{
    public function test_module_seeder_registers_and_enables_organizations(): void
    {
        (new ModuleSeeder)->run();

        $module = Module::where('key', 'organizations')->first();
        $this->assertNotNull($module);
        $this->assertTrue($module->enabled);
        $this->assertSame('Organizaciones', $module->name);
    }

    public function test_role_permission_seeder_creates_organizations_permissions(): void
    {
        (new ModuleSeeder)->run();
        (new RolePermissionSeeder)->run();

        $this->assertNotNull(Permission::where('name', 'organizations.view')->first());
        $this->assertNotNull(Permission::where('name', 'organizations.update')->first());

        $superAdmin = Role::where('name', 'super_admin')->first();
        $this->assertTrue($superAdmin->hasPermission('organizations.view'));

        $admin = Role::where('name', 'admin')->first();
        $this->assertTrue($admin->hasPermission('organizations.view'));
        // POST-F9 #4: Organizations pasa de scaffold (SIN CRUD, D039-F9A) a módulo
        // real administrado por admin -> create/update/delete otorgados (ver DECISIONS).
        $this->assertTrue($admin->hasPermission('organizations.delete'));
    }

    public function test_super_admin_can_access_organizations_scaffold(): void
    {
        $this->enableModules(['organizations']);

        $this->actingAs($this->superAdmin())
            ->get(route('organizations.index'))
            ->assertOk();
    }

    public function test_user_with_organizations_view_can_access(): void
    {
        $this->enableModules(['organizations']);

        $this->actingAs($this->userWith(['organizations.view']))
            ->get(route('organizations.index'))
            ->assertOk();
    }

    public function test_user_without_permission_gets_403(): void
    {
        $this->enableModules(['organizations']);

        $this->actingAs($this->userWith(['dashboard.view']))
            ->get(route('organizations.index'))
            ->assertForbidden();
    }
}
