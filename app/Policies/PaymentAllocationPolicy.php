<?php

namespace App\Policies;

use App\Models\PaymentAllocation;
use App\Models\User;

/**
 * Asignaciones de pagos a cargos: asignar requiere financial.payments.allocate;
 * revertir (desasignar) es una operación administrativa correctiva (financial.adjustments.create).
 */
class PaymentAllocationPolicy
{
    public function view(User $user, PaymentAllocation $allocation): bool
    {
        return $user->hasPermissionTo('financial.payments.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('financial.payments.allocate');
    }

    public function reverse(User $user, PaymentAllocation $allocation): bool
    {
        return $user->hasPermissionTo('financial.adjustments.create');
    }
}
