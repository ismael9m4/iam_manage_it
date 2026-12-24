<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Permisos granulares de Laboratory (Fase 5, RBAC, SECURITY.md + MODULES.md §matriz V1).
 * Aditivo sobre RolePermissionSeeder y ServicePermissionSeeder.
 *
 * IMPORTANTE: el middleware `permission:` usa hasPermissionTo() directamente (sin bypass de
 * super_admin), por lo que estos permisos también se otorgan a super_admin.
 *
 * laboratory.credentials.reveal es SENSIBLE (SECURITY.md: permiso específico, auditoría por
 * consulta): solo super_admin y admin lo reciben.
 */
class LaboratoryPermissionSeeder extends Seeder
{
    private array $permissions = [
        'laboratory.view',
        'laboratory.create',
        'laboratory.update',
        'laboratory.delete',
        'laboratory.close_egress',
        'laboratory.cancel',
        'laboratory.credentials.reveal',
    ];

    private array $roleGrants = [
        'super_admin' => 'all',
        'admin' => [
            'laboratory.view', 'laboratory.create', 'laboratory.update', 'laboratory.delete',
            'laboratory.close_egress', 'laboratory.cancel', 'laboratory.credentials.reveal',
        ],
        'secretary' => [
            'laboratory.view',
        ],
        'technician' => [
            'laboratory.view', 'laboratory.create', 'laboratory.update', 'laboratory.close_egress',
        ],
        'operator' => [
            'laboratory.view', 'laboratory.create', 'laboratory.update',
        ],
        'viewer' => [
            'laboratory.view',
        ],
    ];

    public function run(): void
    {
        foreach ($this->permissions as $name) {
            Permission::firstOrCreate(
                ['name' => $name],
                ['description' => 'Permiso '.$name]
            );
        }

        foreach ($this->roleGrants as $roleName => $perms) {
            $role = Role::where('name', $roleName)->first();
            if (! $role) {
                continue;
            }

            if ($perms === 'all') {
                $role->permissions()->syncWithoutDetaching(Permission::pluck('id'));
            } else {
                $role->permissions()->syncWithoutDetaching(Permission::whereIn('name', $perms)->pluck('id'));
            }
        }
    }
}
