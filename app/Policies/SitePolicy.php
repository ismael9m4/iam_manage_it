<?php

namespace App\Policies;

use App\Models\Site;
use App\Models\User;

class SitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('sites.view');
    }

    public function view(User $user, Site $site): bool
    {
        return $user->hasPermissionTo('sites.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('sites.create');
    }

    public function update(User $user, Site $site): bool
    {
        return $user->hasPermissionTo('sites.update');
    }

    public function delete(User $user, Site $site): bool
    {
        return $user->hasPermissionTo('sites.delete');
    }
}
