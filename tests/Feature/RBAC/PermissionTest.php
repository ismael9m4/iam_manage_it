<?php

namespace Tests\Feature\RBAC;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName, array $permissions = []): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-88888888-8'],
            ['name' => 'Test Org', 'active' => true]
        );

        $role = Role::firstOrCreate(['name' => $roleName], ['description' => "Role {$roleName}"]);

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Test User',
            'email' => "{$roleName}@example.com",
            'password' => bcrypt('password'),
            'active' => true,
        ]);

        $user->roles()->attach($role);

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName]);
            $role->permissions()->attach($perm);
        }

        return $user;
    }

    public function test_user_with_permission_can_access(): void
    {
        $user = $this->createUserWithRole('operator', ['clients.view', 'clients.create']);
        $this->actingAs($user);

        $this->assertTrue($user->hasPermissionTo('clients.view'));
        $this->assertTrue($user->hasPermissionTo('clients.create'));
    }

    public function test_user_without_permission_is_denied(): void
    {
        $user = $this->createUserWithRole('viewer', ['clients.view']);
        $this->actingAs($user);

        $this->assertFalse($user->hasPermissionTo('clients.delete'));
        $this->assertFalse($user->hasPermissionTo('financial.refunds.approve'));
    }

    public function test_user_with_role_has_correct_permissions(): void
    {
        $user = $this->createUserWithRole('technician', [
            'equipment.view', 'equipment.update',
            'services.view', 'services.update', 'services.close',
        ]);
        $this->actingAs($user);

        $this->assertTrue($user->hasRole('technician'));
        $this->assertTrue($user->hasPermissionTo('services.close'));
        $this->assertFalse($user->hasPermissionTo('financial.payments.create'));
    }

    public function test_super_admin_has_all_permissions(): void
    {
        $user = $this->createUserWithRole('super_admin');
        $this->actingAs($user);

        $this->assertTrue($user->hasRole('super_admin'));
        $this->assertTrue($user->can('any.permission.here'));
    }
}
