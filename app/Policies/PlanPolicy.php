<?php

namespace App\Policies;

use App\Models\Plan;
use App\Models\User;

class PlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('affiliations.view');
    }

    public function view(User $user, Plan $plan): bool
    {
        return $user->hasPermissionTo('affiliations.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('affiliations.create');
    }

    public function update(User $user, Plan $plan): bool
    {
        return $user->hasPermissionTo('affiliations.update');
    }

    public function delete(User $user, Plan $plan): bool
    {
        return $user->hasPermissionTo('affiliations.delete');
    }
}
