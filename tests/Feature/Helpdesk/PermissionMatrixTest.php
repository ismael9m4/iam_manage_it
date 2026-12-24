<?php

namespace Tests\Feature\Helpdesk;

use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\ChatPermissionSeeder;
use Database\Seeders\HelpdeskPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Matriz de permisos por rol de Fase 10 (D098), materializada por seeders idempotentes. */
class PermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, string> */
    private function permissionsOf(string $role): array
    {
        return Role::where('name', $role)->firstOrFail()->permissions()->pluck('name')->all();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(HelpdeskPermissionSeeder::class);
        $this->seed(ChatPermissionSeeder::class);
    }

    public function test_matrix_by_role(): void
    {
        $operator = $this->permissionsOf('operator');
        $this->assertContains('tickets.create', $operator);
        $this->assertContains('requests.create', $operator);
        foreach (['tickets.close', 'tickets.assign', 'tickets.update', 'audit.view', 'chat.view', 'changes.approve'] as $denied) {
            $this->assertNotContains($denied, $operator, $denied);
        }

        $technician = $this->permissionsOf('technician');
        foreach (['tickets.update', 'tickets.close', 'inventory.view', 'inventory.update', 'sites.view'] as $granted) {
            $this->assertContains($granted, $technician, $granted);
        }
        foreach (['requests.approve', 'changes.approve', 'financial.view', 'sites.create'] as $denied) {
            $this->assertNotContains($denied, $technician, $denied);
        }

        $manager = $this->permissionsOf('manager');
        foreach (['tickets.view', 'tickets.create', 'tickets.update', 'tickets.assign', 'reports.view', 'changes.approve'] as $granted) {
            $this->assertContains($granted, $manager, $granted);
        }
        $this->assertNotContains('chat.view', $manager);

        $viewer = $this->permissionsOf('viewer');
        foreach (['tickets', 'requests', 'changes', 'sites', 'inventory'] as $module) {
            $this->assertContains($module.'.view', $viewer);
            $this->assertEmpty(array_filter($viewer, fn ($p) => str_starts_with($p, $module.'.') && $p !== $module.'.view'), $module);
        }

        $this->assertContains('chat.update', $this->permissionsOf('admin'));
        $this->assertContains('changes.approve', $this->permissionsOf('super_admin'));
    }

    public function test_seeders_are_idempotent_and_revoke_out_of_matrix_permissions(): void
    {
        $operator = Role::where('name', 'operator')->firstOrFail();
        $operator->permissions()->syncWithoutDetaching(Permission::where('name', 'tickets.close')->pluck('id'));

        $this->seed(HelpdeskPermissionSeeder::class);
        $this->seed(HelpdeskPermissionSeeder::class);

        $this->assertNotContains('tickets.close', $this->permissionsOf('operator'));
        $this->assertSame(
            count(array_unique($this->permissionsOf('operator'))),
            count($this->permissionsOf('operator'))
        );
        // No toca módulos ajenos a la matriz.
        $this->assertContains('clients.view', $this->permissionsOf('operator'));
    }
}
