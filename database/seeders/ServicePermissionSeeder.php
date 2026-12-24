<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Permisos granulares de Services / Specialists / Agenda (Fase 4, RBAC).
 * Aditivo sobre RolePermissionSeeder. Matriz de roles según MODULES.md §matriz V1.
 *
 * IMPORTANTE: el middleware `permission:` usa hasPermissionTo() directamente (sin bypass de
 * super_admin), por lo que estos permisos también se otorgan a super_admin.
 */
class ServicePermissionSeeder extends Seeder
{
    private array $permissions = [
        'services.view',
        'services.create',
        'services.update',
        'services.delete',
        'services.assign',
        'services.close',
        'services.cancel',
        'specialists.view',
        'specialists.create',
        'specialists.update',
        'specialists.delete',
        'appointments.view',
        'appointments.create',
        'appointments.update',
        'appointments.delete',
        'appointments.manage',
    ];

    private array $roleGrants = [
        'super_admin' => 'all',
        'admin' => [
            'services.view', 'services.create', 'services.update', 'services.delete',
            'services.assign', 'services.close', 'services.cancel',
            'specialists.view', 'specialists.create', 'specialists.update', 'specialists.delete',
            'appointments.view', 'appointments.create', 'appointments.update', 'appointments.delete',
            'appointments.manage',
        ],
        'manager' => [
            'services.view', 'services.create', 'services.update',
            'services.assign',
            'specialists.view',
            'appointments.view', 'appointments.create', 'appointments.update',
            'appointments.manage',
        ],
        'secretary' => [
            'services.view', 'services.create', 'services.update', 'services.assign',
            'specialists.view',
            'appointments.view', 'appointments.create', 'appointments.update',
        ],
        'technician' => [
            'services.view', 'services.update', 'services.close',
            'specialists.view',
            'appointments.view', 'appointments.update',
        ],
        'operator' => [
            'services.view', 'services.create',
            'specialists.view',
            'appointments.view', 'appointments.create',
        ],
        'viewer' => [
            'services.view', 'specialists.view', 'appointments.view',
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
