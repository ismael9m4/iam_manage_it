<?php

namespace App\Policies;

use App\Models\Equipment;
use App\Models\User;

/**
 * RBAC del módulo Equipment (SECURITY.md, MODULES.md, STATE-MACHINES.md).
 * Convención equipment.{action}. Toda autorización en backend; nunca por ocultamiento visual.
 */
class EquipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('equipment.view');
    }

    public function view(User $user, Equipment $equipment): bool
    {
        return $user->hasPermissionTo('equipment.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('equipment.create');
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $user->hasPermissionTo('equipment.update');
    }

    public function delete(User $user, Equipment $equipment): bool
    {
        return $user->hasPermissionTo('equipment.delete');
    }

    /**
     * Retiro/baja terminal (retired|sold|lost) y reversión administrativa → equipment.retire
     * (STATE-MACHINES.md Equipment.status).
     */
    public function retire(User $user, Equipment $equipment): bool
    {
        return $user->hasPermissionTo('equipment.retire');
    }

    public function restore(User $user, Equipment $equipment): bool
    {
        return $user->hasPermissionTo('equipment.update');
    }
}
