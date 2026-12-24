<?php

namespace App\Policies;

use App\Models\Refund;
use App\Models\User;

/**
 * Reintegros: permisos diferenciados por etapa (STATE-MACHINES Refund, SECURITY.md).
 */
class RefundPolicy
{
    public function view(User $user): bool
    {
        return $user->hasPermissionTo('financial.refunds.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('financial.refunds.create');
    }

    public function approve(User $user, Refund $refund): bool
    {
        return $user->hasPermissionTo('financial.refunds.approve');
    }

    public function reject(User $user, Refund $refund): bool
    {
        return $user->hasPermissionTo('financial.refunds.reject');
    }

    public function cancel(User $user, Refund $refund): bool
    {
        return $user->hasPermissionTo('financial.refunds.cancel');
    }

    public function execute(User $user, Refund $refund): bool
    {
        return $user->hasPermissionTo('financial.refunds.execute');
    }
}
