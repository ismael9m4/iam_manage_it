<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Permisos y matriz de Fase 9-A (Users / Administration / Settings).
 * Aditivo sobre RolePermissionSeeder (patrón Fase8PermissionSeeder):
 * - Crea los permisos de usuarios y módulos bajo `administration`.
 * - Refuerza la matriz por rol: admin recibe la gestión (D037/D038/D041),
 *   manager recibe solo lectura de usuarios (administration.users.view),
 *   super_admin recibe todo explícitamente (los middlewares no tienen bypass).
 */
class Fase9APermissionSeeder extends Seeder
{
    private array $permissions = [
        'administration.users.view',
        'administration.users.create',
        'administration.users.update',
        'administration.roles.assign',
        'administration.modules.update',
    ];

    private array $roleGrants = [
        'super_admin' => 'all',
        'admin' => [
            'administration.users.view',
            'administration.users.create',
            'administration.users.update',
            'administration.roles.assign',
            'administration.modules.update',
        ],
        'manager' => [
            'administration.users.view',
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
