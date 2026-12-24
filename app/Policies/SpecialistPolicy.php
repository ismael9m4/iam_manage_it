<?php

namespace App\Policies;

use App\Models\Specialist;
use App\Models\User;

/**
 * RBAC del módulo Specialists (SECURITY.md, MODULES.md). Convención specialists.{action}.
 */
class SpecialistPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('specialists.view');
    }

    public function view(User $user, Specialist $specialist): bool
    {
        return $user->hasPermissionTo('specialists.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('specialists.create');
    }

    public function update(User $user, Specialist $specialist): bool
    {
        return $user->hasPermissionTo('specialists.update');
    }

    public function delete(User $user, Specialist $specialist): bool
    {
        return $user->hasPermissionTo('specialists.delete');
    }
}
