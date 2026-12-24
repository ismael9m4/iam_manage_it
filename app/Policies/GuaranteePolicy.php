<?php

namespace App\Policies;

use App\Models\Guarantee;
use App\Models\User;

/**
 * RBAC de garantías (módulo guarantees).
 * guarantees.view (listar/ver), guarantees.create (otorgar), guarantees.annul (anular).
 */
class GuaranteePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('guarantees.view');
    }

    public function view(User $user, Guarantee $guarantee): bool
    {
        return $user->hasPermissionTo('guarantees.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('guarantees.create');
    }

    public function annul(User $user, Guarantee $guarantee): bool
    {
        return $user->hasPermissionTo('guarantees.annul');
    }
}
