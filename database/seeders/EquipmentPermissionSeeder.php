<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Permisos granulares del módulo Equipment (Fase 3).
 * Aditivo sobre RolePermissionSeeder (que ya crea equipment.view/create/update/delete):
 * crea equipment.retire (bajas terminales y su reversión, STATE-MACHINES.md) y lo otorga.
 *
 * IMPORTANTE: el middleware `permission:` usa hasPermissionTo() directamente (sin bypass de
 * super_admin vía Gate::before), por lo que también se otorga a super_admin.
 */
class EquipmentPermissionSeeder extends Seeder
{
    private array $permissions = [
        'equipment.retire',
    ];

    private array $roleGrants = [
        'super_admin' => 'all',
        'admin' => [
            'equipment.retire',
        ],
        'manager' => [
            'equipment.retire',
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
                $ids = Permission::whereIn('name', $perms)->pluck('id');
                $role->permissions()->syncWithoutDetaching($ids);
            }
        }
    }
}
