<?php

namespace App\Policies;

use App\Models\Module;
use App\Models\User;
use App\Services\Reports\ReportDefinition;

/**
 * Autorización de reportes Fase 8 (#32).
 * La vista requiere reports.view + permiso del módulo de datos fuente;
 * la exportación exige reports.export además del módulo fuente.
 * Se registran como gates `reports.view` / `reports.export` en AppServiceProvider
 * (el permiso reports.search es independiente, búsqueda global #35).
 */
class ReportPolicy
{
    public function viewAny(User $user, ReportDefinition $definition): bool
    {
        return $user->hasPermissionTo('reports.view')
            && $user->hasPermissionTo($definition->module.'.view')
            && $this->moduleEnabled($definition);
    }

    public function export(User $user, ReportDefinition $definition): bool
    {
        return $user->hasPermissionTo('reports.export')
            && $user->hasPermissionTo($definition->module.'.view')
            && $this->moduleEnabled($definition);
    }

    /**
     * Un reporte de un módulo desactivado queda bloqueado (Fase 10): desactivar
     * `inventory` oculta y bloquea también sus reportes, sin borrar datos.
     * Se aplica a los módulos fuente de Fase 10; los reportes previos conservan
     * su comportamiento (su módulo fuente puede no estar registrado).
     */
    private function moduleEnabled(ReportDefinition $definition): bool
    {
        if (! in_array($definition->module, ['inventory'], true)) {
            return true;
        }

        return Module::where('key', $definition->module)->where('enabled', true)->exists();
    }
}
