<?php

namespace App\Policies;

use App\Models\ChangeRequest;
use App\Models\User;

class ChangeRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('changes.view');
    }

    public function view(User $user, ChangeRequest $change): bool
    {
        return $user->hasPermissionTo('changes.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('changes.create');
    }

    public function update(User $user, ChangeRequest $change): bool
    {
        return $user->hasPermissionTo('changes.update') && ! $change->status->isTerminal();
    }

    public function approve(User $user, ChangeRequest $change): bool
    {
        return $user->hasPermissionTo('changes.approve') && ! $change->status->isTerminal();
    }

    public function reject(User $user, ChangeRequest $change): bool
    {
        return $user->hasPermissionTo('changes.reject') && ! $change->status->isTerminal();
    }

    public function implement(User $user, ChangeRequest $change): bool
    {
        // El estado (sólo `approved`) lo valida ChangeService con un error 422 explícito.
        return $user->hasPermissionTo('changes.implement');
    }
}
