<?php

namespace App\Policies;

use App\Models\LaboratoryEntry;
use App\Models\User;

/**
 * RBAC del módulo Laboratory (SECURITY.md, MODULES.md, STATE-MACHINES.md).
 * Convención laboratory.{action}.
 */
class LaboratoryEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('laboratory.view');
    }

    public function view(User $user, LaboratoryEntry $entry): bool
    {
        return $user->hasPermissionTo('laboratory.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('laboratory.create');
    }

    public function update(User $user, LaboratoryEntry $entry): bool
    {
        return $user->hasPermissionTo('laboratory.update');
    }

    public function delete(User $user, LaboratoryEntry $entry): bool
    {
        return $user->hasPermissionTo('laboratory.delete');
    }

    public function closeEgress(User $user, LaboratoryEntry $entry): bool
    {
        return $user->hasPermissionTo('laboratory.close_egress');
    }

    public function cancel(User $user, LaboratoryEntry $entry): bool
    {
        return $user->hasPermissionTo('laboratory.cancel');
    }
}
