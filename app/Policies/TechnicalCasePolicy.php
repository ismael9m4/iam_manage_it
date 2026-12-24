<?php

namespace App\Policies;

use App\Models\TechnicalCase;
use App\Models\User;

class TechnicalCasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('cases.view');
    }

    public function view(User $user, TechnicalCase $case): bool
    {
        if (! $user->hasPermissionTo('cases.view')) {
            return false;
        }

        return ! $user->isTechnician()
            || $case->events()->where('user_id', $user->id)->exists()
            || $case->tickets()->whereHas('assignments', fn ($q) => $q->whereNull('unassigned_at')->where('user_id', $user->id))->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('cases.create');
    }

    public function update(User $user, TechnicalCase $case): bool
    {
        return $user->hasPermissionTo('cases.update') && $this->view($user, $case);
    }

    public function close(User $user, TechnicalCase $case): bool
    {
        return $user->hasPermissionTo('cases.close') && $this->view($user, $case);
    }
}
