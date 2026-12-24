<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\ServiceAssignment;
use App\Models\User;

/**
 * RBAC del módulo Services (SECURITY.md, MODULES.md, STATE-MACHINES.md).
 * Convención services.{action}.
 *
 * Auditoría #10: ownership del TÉCNICO. Un usuario técnico (rol technician o
 * usuario con especialista vinculado, specialists.user_id) sólo puede ver y
 * editar los servicios con asignación vigente (D019, unassigned_at IS NULL) a
 * uno de SUS especialistas. Los roles de acceso total (super_admin/admin/manager)
 * y el resto de roles con permiso siguen viendo/editando por RBAC simple.
 */
class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('services.view');
    }

    public function view(User $user, Service $service): bool
    {
        if (! $user->hasPermissionTo('services.view')) {
            return false;
        }

        return $this->allowedFor($user, $service);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('services.create');
    }

    public function update(User $user, Service $service): bool
    {
        if (! $user->hasPermissionTo('services.update')) {
            return false;
        }

        return $this->allowedFor($user, $service);
    }

    public function delete(User $user, Service $service): bool
    {
        return $user->hasPermissionTo('services.delete');
    }

    public function assign(User $user, Service $service): bool
    {
        return $user->hasPermissionTo('services.assign');
    }

    public function close(User $user, Service $service): bool
    {
        return $user->hasPermissionTo('services.close');
    }

    public function cancel(User $user, Service $service): bool
    {
        return $user->hasPermissionTo('services.cancel');
    }

    /**
     * Ownership D019: el técnico sólo accede a sus servicios asignados (anti-IDOR).
     * Para el resto de usuarios la regla sigue siendo sólo de permiso (V1 single-tenant).
     */
    protected function allowedFor(User $user, Service $service): bool
    {
        if (! $user->isTechnician()) {
            return true;
        }

        return ServiceAssignment::query()
            ->where('service_id', $service->id)
            ->whereNull('unassigned_at')
            ->whereHas('specialist', fn ($q) => $q->where('user_id', $user->id))
            ->exists();
    }
}
