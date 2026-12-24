<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    private array $modules = [
        'dashboard', 'settings', 'organizations', 'clients', 'affiliations',
        'equipment', 'services', 'cases', 'laboratory', 'budgets',
        'financial', 'inventory', 'specialists', 'appointments',
        'tickets', 'requests', 'changes', 'sites', 'chat',
        'reports', 'contacts', 'notifications', 'audit', 'qr_labels',
        'guarantees', 'administration',
    ];

    private array $actions = [
        'view', 'create', 'update', 'delete', 'export', 'import',
        'assign', 'close', 'reopen', 'approve', 'reject', 'cancel',
        'implement', 'execute', 'reveal', 'restore',
    ];

    private array $roles = [
        'super_admin' => 'Acceso total al sistema',
        'admin' => 'Administrador general',
        'manager' => 'Gerente / Supervisor',
        'technician' => 'Técnico / Personal',
        'operator' => 'Operador / Recepcionista',
        'viewer' => 'Solo lectura',
    ];

    private array $rolePermissions = [
        'super_admin' => 'all',
        'admin' => [
            'settings.view', 'settings.update',
            // POST-F9 #4: CRUD de organizaciones (multiempresa) administrado por admin.
            'organizations.view', 'organizations.create', 'organizations.update', 'organizations.delete',
            'clients.view', 'clients.create', 'clients.update', 'clients.delete',
            'affiliations.view', 'affiliations.create', 'affiliations.update', 'affiliations.delete',
            'equipment.view', 'equipment.create', 'equipment.update', 'equipment.delete',
            'services.view', 'services.create', 'services.update', 'services.assign', 'services.close',
            'laboratory.view', 'laboratory.create', 'laboratory.update', 'laboratory.close',
            'budgets.view', 'budgets.create', 'budgets.update', 'budgets.approve', 'budgets.reject',
            'financial.view', 'financial.payments.create', 'financial.refunds.approve',
            'specialists.view', 'specialists.create', 'specialists.update',
            'appointments.view', 'appointments.create', 'appointments.update',
            'reports.view', 'reports.export',
            'contacts.view', 'contacts.create', 'contacts.update',
            'audit.view',
            'qr_labels.view', 'qr_labels.create', 'qr_labels.update', 'qr_labels.delete',
            'guarantees.view', 'guarantees.create', 'guarantees.annul',
            'administration.view', 'administration.create', 'administration.update', 'administration.delete',
        ],
        'manager' => [
            'clients.view', 'clients.create', 'clients.update',
            'affiliations.view', 'affiliations.create', 'affiliations.update', 'affiliations.delete',
            'equipment.view', 'equipment.create', 'equipment.update',
            'services.view', 'services.create', 'services.update', 'services.assign', 'services.close',
            'laboratory.view', 'laboratory.create', 'laboratory.update', 'laboratory.close',
            'budgets.view', 'budgets.create', 'budgets.update', 'budgets.approve',
            'financial.view', 'financial.payments.create',
            'specialists.view', 'specialists.create', 'specialists.update',
            'appointments.view', 'appointments.create', 'appointments.update',
            'reports.view', 'reports.export',
            'contacts.view', 'contacts.create', 'contacts.update',
            'audit.view',
            'qr_labels.view', 'qr_labels.create',
            'guarantees.view',
        ],
        'technician' => [
            'clients.view',
            'equipment.view', 'equipment.update',
            'services.view', 'services.update', 'services.close',
            'laboratory.view', 'laboratory.update', 'laboratory.close',
            'budgets.view',
            'specialists.view',
            'appointments.view',
            'contacts.view',
            'qr_labels.view',
            'guarantees.view',
        ],
        'operator' => [
            'clients.view', 'clients.create', 'clients.update',
            'affiliations.view', 'affiliations.create',
            'equipment.view', 'equipment.create',
            'services.view', 'services.create', 'services.update',
            'laboratory.view', 'laboratory.create',
            'budgets.view', 'budgets.create',
            'financial.view', 'financial.payments.create',
            'specialists.view',
            'appointments.view', 'appointments.create',
            'contacts.view', 'contacts.create',
            'qr_labels.view',
            'guarantees.view',
        ],
        'viewer' => [
            'dashboard.view',
            'clients.view', 'affiliations.view', 'equipment.view',
            'services.view', 'laboratory.view',
            'budgets.view', 'financial.view', 'specialists.view',
            'appointments.view', 'contacts.view', 'reports.view',
            'qr_labels.view',
            'guarantees.view',
        ],
    ];

    public function run(): void
    {
        foreach ($this->modules as $module) {
            foreach ($this->actions as $action) {
                Permission::firstOrCreate(
                    ['name' => "{$module}.{$action}"],
                    ['description' => "Permite {$action} en {$module}"]
                );
            }
        }

        foreach ($this->roles as $name => $description) {
            $role = Role::firstOrCreate(
                ['name' => $name],
                ['description' => $description]
            );

            $permissions = $this->rolePermissions[$name];

            if ($permissions === 'all') {
                $role->permissions()->sync(Permission::pluck('id'));
            } elseif (is_array($permissions)) {
                // Fase 10: los módulos de mesa de ayuda/inventario/chat tienen matriz propia (D098).
                $permissions = array_merge(
                    $permissions,
                    HelpdeskPermissionSeeder::permissionsFor($name),
                    ChatPermissionSeeder::permissionsFor($name),
                );
                $permissionIds = Permission::whereIn('name', $permissions)->pluck('id');
                $role->permissions()->sync($permissionIds);
            }
        }

        // F9-D: descripción visible del rol technician -> 'Técnico / Personal' (labels, no name).
        Role::query()->where('name', 'technician')->update(['description' => 'Técnico / Personal']);
    }
}
