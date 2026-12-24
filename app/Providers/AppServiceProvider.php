<?php

namespace App\Providers;

use App\Models\Equipment;
use App\Models\Service;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Policies\GlobalSearchPolicy;
use App\Policies\ReportPolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Fase 10 (D081): mapa de dependencias usa aliases estables, no FQCN en BD.
        Relation::morphMap([
            'equipment' => Equipment::class,
            'site' => Site::class,
            'service' => Service::class,
            'ticket' => Ticket::class,
        ]);

        $this->registerGates();
    }

    /**
     * Register RBAC gates following {module}.{action} convention.
     *
     * Usage: @can('clients.view') or Gate::allows('clients.view')
     * Super admin bypass via Gate::before.
     */
    protected function registerGates(): void
    {
        $modules = [
            'settings', 'organizations', 'clients', 'affiliations',
            'equipment', 'services', 'cases', 'laboratory', 'budgets',
            'financial', 'inventory', 'specialists', 'appointments',
            'reports', 'dashboard', 'notifications', 'contacts',
            'audit', 'qr_labels', 'guarantees', 'administration',
            // Fase 10: mesa de ayuda, sedes, inventario operativo y chatbot.
            'tickets', 'requests', 'changes', 'sites', 'chat',
        ];

        $actions = [
            'view', 'create', 'update', 'delete', 'export', 'import',
            'assign', 'close', 'reopen', 'approve', 'reject', 'cancel',
            'implement', 'execute', 'reveal', 'restore',
            'retire', 'annul',
        ];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $permissionName = "{$module}.{$action}";
                Gate::define($permissionName, function (User $user) use ($permissionName) {
                    return $user->hasPermissionTo($permissionName);
                });
            }
        }

        Gate::before(function (User $user) {
            if ($user->hasRole('super_admin')) {
                return true;
            }
        });

        // Fase 8 — Reportes (#32): políticas por tipo de reporte (módulo fuente incluido).
        Gate::define('reports.view', [ReportPolicy::class, 'viewAny']);
        Gate::define('reports.export', [ReportPolicy::class, 'export']);
        // Fase 8 — Búsqueda global (#35).
        Gate::define('reports.search', [GlobalSearchPolicy::class, 'view']);
    }
}
