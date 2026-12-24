<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Permisos financieros granulares (RBAC, SECURITY.md + Fase 2 §23).
 * Aditivo sobre RolePermissionSeeder: los permisos del módulo `financial` se crean con
 * firstOrCreate y se otorgan a los roles pertinentes.
 *
 * IMPORTANTE: el middleware `permission:` usa hasPermissionTo() directamente (no el bypass de
 * super_admin vía Gate::before), por lo que TAMBIÉN se otorgan estos permisos a super_admin.
 */
class FinancialPermissionSeeder extends Seeder
{
    private array $permissions = [
        'financial.charges.view',
        'financial.charges.create',
        'financial.charges.update',
        'financial.payments.view',
        'financial.payments.create',
        'financial.payments.allocate',
        'financial.credits.view',
        'financial.credits.create',
        'financial.debits.view',
        'financial.debits.create',
        'financial.refunds.view',
        'financial.refunds.create',
        'financial.refunds.approve',
        'financial.refunds.execute',
        'financial.refunds.reject',
        'financial.refunds.cancel',
        'financial.adjustments.view',
        'financial.adjustments.create',
        'financial.payment_methods.manage',
    ];

    private array $roleGrants = [
        'super_admin' => 'all',
        'admin' => [
            'financial.charges.view', 'financial.charges.create', 'financial.charges.update',
            'financial.payments.view', 'financial.payments.create', 'financial.payments.allocate',
            'financial.credits.view', 'financial.credits.create',
            'financial.debits.view', 'financial.debits.create',
            'financial.refunds.view', 'financial.refunds.create', 'financial.refunds.approve',
            'financial.refunds.execute', 'financial.refunds.reject', 'financial.refunds.cancel',
            'financial.adjustments.view', 'financial.adjustments.create',
            'financial.payment_methods.manage',
        ],
        'manager' => [
            'financial.charges.view', 'financial.charges.create', 'financial.charges.update',
            'financial.payments.view', 'financial.payments.create', 'financial.payments.allocate',
            'financial.credits.view', 'financial.credits.create',
            'financial.debits.view',
            'financial.refunds.view', 'financial.refunds.create', 'financial.refunds.approve',
            'financial.adjustments.view', 'financial.adjustments.create',
        ],
        'operator' => [
            'financial.charges.view', 'financial.charges.create',
            'financial.payments.view', 'financial.payments.create',
            'financial.credits.view', 'financial.credits.create',
            'financial.debits.view',
            'financial.refunds.view', 'financial.refunds.create',
            'financial.adjustments.view',
        ],
        'viewer' => [
            'financial.charges.view', 'financial.payments.view', 'financial.credits.view',
            'financial.debits.view', 'financial.refunds.view', 'financial.adjustments.view',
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
