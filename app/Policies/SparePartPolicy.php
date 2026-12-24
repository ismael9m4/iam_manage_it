<?php

namespace App\Policies;

use App\Models\SparePart;
use App\Models\User;

/**
 * RBAC del módulo SpareParts (SECURITY.md, MODULES.md, D015). Convención spare_parts.{action}.
 */
class SparePartPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('spare_parts.view');
    }

    public function view(User $user, SparePart $part): bool
    {
        return $user->hasPermissionTo('spare_parts.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('spare_parts.create');
    }

    public function update(User $user, SparePart $part): bool
    {
        return $user->hasPermissionTo('spare_parts.update');
    }

    public function delete(User $user, SparePart $part): bool
    {
        return $user->hasPermissionTo('spare_parts.delete');
    }
}
