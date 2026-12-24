<?php

namespace App\Policies;

use App\Models\Dependency;
use App\Models\User;

class DependencyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }

    public function view(User $user, Dependency $dependency): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('inventory.update');
    }

    public function delete(User $user, Dependency $dependency): bool
    {
        return $user->hasPermissionTo('inventory.update');
    }
}
