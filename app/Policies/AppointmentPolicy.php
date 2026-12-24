<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;
use App\Services\AgendaService;

/**
 * RBAC de la Agenda (SECURITY.md, MODULES.md). Convención appointments.{action}.
 *
 * F9-E (PHASE-9-DESIGN-REVIEW §9): un permiso NO concede agenda ajena de forma implícita.
 * - Alcance global (appointments.manage D053 / rol super_admin-admin-manager): agenda
 *   completa (todos los servicios) + gestión de delegaciones.
 * - Técnico (rol technician o usuario con especialista vinculado): SOLO los servicios
 *   con asignación vigente a SU especialista (D019); nunca servicios sin técnico ni
 *   de otro técnico (auditoría #10).
 * - Resto (appointments.view): sus creaciones más agendas delegadas SIEMPRE
 *   explícitas vía agenda_visibility_grants.
 * - La comprobación de ownership vive aquí y en AgendaService::visibleQuery (nunca en la UI).
 */
class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('appointments.view')
            || $user->hasFullAgendaAccess();
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $this->canAccess($user, $appointment);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('appointments.create')
            || $user->hasPermissionTo('appointments.manage');
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $this->canManage($user, $appointment, 'appointments.update');
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $this->canManage($user, $appointment, 'appointments.update');
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $this->canManage($user, $appointment, 'appointments.delete');
    }

    /**
     * Gestión de delegaciones (otorgar/revocar) y lectura total: appointments.manage.
     */
    public function manage(User $user): bool
    {
        return $user->hasFullAgendaAccess();
    }

    protected function canAccess(User $user, Appointment $appointment): bool
    {
        if ($user->hasFullAgendaAccess()) {
            return true;
        }

        if (! $user->hasPermissionTo('appointments.view')) {
            return false;
        }

        return app(AgendaService::class)->canSee($user, $appointment);
    }

    protected function canManage(User $user, Appointment $appointment, string $permission): bool
    {
        if ($user->hasFullAgendaAccess()) {
            return true;
        }

        if (! $user->hasPermissionTo($permission)) {
            return false;
        }

        return app(AgendaService::class)->canSee($user, $appointment);
    }
}
