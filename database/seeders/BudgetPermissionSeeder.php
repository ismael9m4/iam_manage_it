<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Permisos de transiciones de Budgets (Fase 6, RBAC, SECURITY.md + MODULES.md §matriz V1).
 * Aditivo sobre RolePermissionSeeder (que ya crea budgets.view/create/update/delete/
 * approve/reject). Aquí se materializan budgets.send (enviar) y budgets.convert
 * (conversión a servicio, #29) y se completa la matriz de roles.
 *
 * IMPORTANTE: el middleware `permission:` usa hasPermissionTo() directamente (sin bypass de
 * super_admin), por lo que estos permisos también se otorgan a super_admin.
 */
class BudgetPermissionSeeder extends Seeder
{
    private array $permissions = [
        'budgets.view',
        'budgets.create',
        'budgets.update',
        'budgets.delete',
        'budgets.send',
        'budgets.approve',
        'budgets.reject',
        'budgets.convert',
    ];

    private array $roleGrants = [
        'super_admin' => 'all',
        'admin' => [
            'budgets.view', 'budgets.create', 'budgets.update', 'budgets.delete',
            'budgets.send', 'budgets.approve', 'budgets.reject', 'budgets.convert',
        ],
        'manager' => [
            'budgets.view', 'budgets.create', 'budgets.update',
            'budgets.send', 'budgets.approve', 'budgets.reject',
        ],
        'technician' => [
            'budgets.view',
        ],
        'operator' => [
            'budgets.view', 'budgets.create', 'budgets.send',
        ],
        'viewer' => [
            'budgets.view',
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
