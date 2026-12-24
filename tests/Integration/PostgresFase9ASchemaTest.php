<?php

namespace Tests\Integration;

use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\Fase9APermissionSeeder;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 9-A contra PostgreSQL real (phpunit.integration.xml):
 * - D039: organizations registrada/habilitada y permisos organizations.* (aditivos).
 * - D037/D038: permisos administration.users.*, roles-por-usuario y super_admin.
 * - Constraint users.email único (crear usuario duplicado no puede persistir).
 * Los seeders se corren manualmente (no hay seeders automáticos en integración).
 */
class PostgresFase9ASchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function seedFase9A(): void
    {
        (new ModuleSeeder)->run();
        (new RolePermissionSeeder)->run();
        (new Fase9APermissionSeeder)->run();
    }

    public function test_organizations_module_is_registered_and_enabled(): void
    {
        $this->seedFase9A();

        $module = Module::where('key', 'organizations')->first();
        $this->assertNotNull($module);
        $this->assertTrue($module->enabled);
    }

    public function test_fase9a_permissions_exist_with_matrix(): void
    {
        $this->seedFase9A();

        foreach ([
            'organizations.view',
            'administration.users.view',
            'administration.users.create',
            'administration.users.update',
            'administration.roles.assign',
            'administration.modules.update',
        ] as $permission) {
            $this->assertNotNull(Permission::where('name', $permission)->first(), "Falta {$permission}");
        }

        $superAdmin = Role::where('name', 'super_admin')->first();
        $this->assertTrue($superAdmin->hasPermission('administration.users.create'));

        $admin = Role::where('name', 'admin')->first();
        foreach ([
            'administration.users.view',
            'administration.users.create',
            'administration.users.update',
            'administration.roles.assign',
            'administration.modules.update',
            'organizations.view',
        ] as $permission) {
            $this->assertTrue($admin->hasPermission($permission), "admin no tiene {$permission}");
        }
    }

    public function test_role_assignment_pivot_works_on_postgres(): void
    {
        $this->seedFase9A();

        $org = Organization::create(['name' => 'PG Org', 'tax_id' => '20-99999999-9', 'active' => true]);

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Test',
            'email' => 'pg-f9a@example.com',
            'password' => 'password',
            'active' => true,
        ]);

        $role = Role::where('name', 'admin')->first();
        $user->roles()->attach($role);

        $this->assertTrue($user->fresh()->hasRole('admin'));
        $this->assertTrue($user->hasPermissionTo('administration.users.update'));
    }

    public function test_users_email_unique_is_enforced(): void
    {
        $org = Organization::create(['name' => 'PG Org', 'tax_id' => '20-99999999-9', 'active' => true]);

        User::create([
            'organization_id' => $org->id,
            'name' => 'A',
            'email' => 'dup@example.com',
            'password' => 'password',
            'active' => true,
        ]);

        $this->expectException(\Throwable::class);

        User::create([
            'organization_id' => $org->id,
            'name' => 'B',
            'email' => 'dup@example.com',
            'password' => 'password',
            'active' => true,
        ]);
    }
}
