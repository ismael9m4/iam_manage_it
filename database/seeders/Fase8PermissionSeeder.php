<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Permisos y matriz de Fase 8 (Dashboard/Reports/Search/Notifications/API).
 * Aditivo sobre RolePermissionSeeder:
 * - Crea el permiso especial `reports.search` (búsqueda global, #35).
 * - Refuerza la matriz por rol: notifications.view (notificaciones personales) y
 *   reports.search para todos los roles operativos; super_admin recibe todo
 *   explícitamente (los middlewares no tienen bypass para super_admin).
 */
class Fase8PermissionSeeder extends Seeder
{
    private array $permissions = [
        'reports.search',
    ];

    private array $roleGrants = [
        'super_admin' => 'all',
        'admin' => [
            'notifications.view',
            'reports.search',
        ],
        'manager' => [
            'notifications.view',
            'reports.search',
        ],
        'technician' => [
            'notifications.view',
            'reports.search',
        ],
        'operator' => [
            'notifications.view',
            'reports.search',
        ],
        'viewer' => [
            'notifications.view',
            'reports.search',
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
