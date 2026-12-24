<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Permisos granulares de SpareParts + Suppliers (Fase 6, RBAC, SECURITY.md + MODULES.md
 * §matriz V1). Proveedores reutilizan el prefijo spare_parts.{action} (mismo módulo).
 *
 * IMPORTANTE: el middleware `permission:` usa hasPermissionTo() directamente (sin bypass de
 * super_admin), por lo que estos permisos también se otorgan a super_admin.
 */
class SparePartPermissionSeeder extends Seeder
{
    private array $permissions = [
        'spare_parts.view',
        'spare_parts.create',
        'spare_parts.update',
        'spare_parts.delete',
    ];

    private array $roleGrants = [
        'super_admin' => 'all',
        'admin' => [
            'spare_parts.view', 'spare_parts.create', 'spare_parts.update', 'spare_parts.delete',
        ],
        'manager' => [
            'spare_parts.view', 'spare_parts.create', 'spare_parts.update',
        ],
        'technician' => [
            'spare_parts.view',
        ],
        'operator' => [
            'spare_parts.view', 'spare_parts.create',
        ],
        'viewer' => [
            'spare_parts.view',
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
