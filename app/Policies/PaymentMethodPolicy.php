<?php

namespace App\Policies;

use App\Models\PaymentMethod;
use App\Models\User;

/**
 * Métodos de pago (D021/D025): administración sensible bajo financial.payment_methods.manage.
 */
class PaymentMethodPolicy
{
    public function view(User $user): bool
    {
        return $user->hasPermissionTo('financial.payments.view');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('financial.payment_methods.manage');
    }

    public function update(User $user, PaymentMethod $method): bool
    {
        return $user->hasPermissionTo('financial.payment_methods.manage');
    }
}
