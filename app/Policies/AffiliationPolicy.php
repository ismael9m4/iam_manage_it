<?php

namespace App\Policies;

use App\Models\Affiliation;
use App\Models\User;

class AffiliationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('affiliations.view');
    }

    public function view(User $user, Affiliation $affiliation): bool
    {
        return $user->hasPermissionTo('affiliations.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('affiliations.create');
    }

    /**
     * Cambio de estado (active/suspended/cancelled/finished). STATE-MACHINES.md usa
     * services.affiliations.update/delete; aquí se consolida bajo affiliations.update.
     */
    public function changeStatus(User $user, Affiliation $affiliation): bool
    {
        return $user->hasPermissionTo('affiliations.update');
    }

    public function update(User $user, Affiliation $affiliation): bool
    {
        return $user->hasPermissionTo('affiliations.update');
    }

    public function delete(User $user, Affiliation $affiliation): bool
    {
        return $user->hasPermissionTo('affiliations.delete');
    }
}
