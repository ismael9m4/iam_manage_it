<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\User;

/**
 * RBAC del módulo Budgets (SECURITY.md, MODULES.md, STATE-MACHINES.md §Budget).
 * Convención budgets.{action}.
 */
class BudgetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('budgets.view');
    }

    public function view(User $user, Budget $budget): bool
    {
        return $user->hasPermissionTo('budgets.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('budgets.create');
    }

    public function update(User $user, Budget $budget): bool
    {
        return $user->hasPermissionTo('budgets.update');
    }

    public function delete(User $user, Budget $budget): bool
    {
        return $user->hasPermissionTo('budgets.delete') && $budget->isEditable();
    }

    public function send(User $user, Budget $budget): bool
    {
        return $user->hasPermissionTo('budgets.send');
    }

    public function approve(User $user, Budget $budget): bool
    {
        return $user->hasPermissionTo('budgets.approve');
    }

    public function reject(User $user, Budget $budget): bool
    {
        return $user->hasPermissionTo('budgets.reject');
    }

    public function convert(User $user, Budget $budget): bool
    {
        return $user->hasPermissionTo('budgets.convert');
    }
}
