<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Permisos granulares de Fase 7 (QR / Labels / Documents).
 * Aditivo sobre RolePermissionSeeder (que ya crea qr_labels.view/create, guarantees.view/create):
 * - guarantees.annul (anulación de garantía, #57)
 * y refuerza la matriz por rol según PHASE-7-DESIGN-REVIEW §13.
 *
 * IMPORTANTE: el middleware `permission:` usa hasPermissionTo() directamente (sin bypass de
 * super_admin vía Gate::before); se otorga también a super_admin como en los demás módulos.
 */
class QrLabelsPermissionSeeder extends Seeder
{
    private array $permissions = [
        'guarantees.annul',
    ];

    private array $roleGrants = [
        'super_admin' => 'all',
        'admin' => [
            'qr_labels.update', 'qr_labels.delete',
            'guarantees.annul',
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
