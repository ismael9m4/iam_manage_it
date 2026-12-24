<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

class ServiceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('requests.view');
    }

    public function view(User $user, ServiceRequest $request): bool
    {
        if (! $user->hasPermissionTo('requests.view')) {
            return false;
        }

        return ! $user->isTechnician() || (int) $request->requested_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('requests.create');
    }

    public function update(User $user, ServiceRequest $request): bool
    {
        return $user->hasPermissionTo('requests.update')
            && (! $user->isTechnician() || (int) $request->requested_by === $user->id);
    }

    public function approve(User $user, ServiceRequest $request): bool
    {
        return $user->hasPermissionTo('requests.approve');
    }

    public function reject(User $user, ServiceRequest $request): bool
    {
        return $user->hasPermissionTo('requests.reject');
    }

    public function implement(User $user, ServiceRequest $request): bool
    {
        return $user->hasPermissionTo('requests.update');
    }
}
