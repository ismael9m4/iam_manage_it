<?php

namespace App\Policies;

use App\Models\FinancialMovement;
use App\Models\User;

/**
 * Autorización backend granular para movimientos financieros (Fase 2 §23/24).
 * Cada operación depende de un permiso `financial.*` específico.
 */
class FinancialMovementPolicy
{
    // --- Cargos ---

    public function viewCharge(User $user): bool
    {
        return $user->hasPermissionTo('financial.charges.view');
    }

    public function createCharge(User $user): bool
    {
        return $user->hasPermissionTo('financial.charges.create');
    }

    public function updateCharge(User $user, FinancialMovement $movement): bool
    {
        return $movement->isCharge() && $user->hasPermissionTo('financial.charges.update');
    }

    // --- Pagos ---

    public function viewPayment(User $user): bool
    {
        return $user->hasPermissionTo('financial.payments.view');
    }

    public function createPayment(User $user): bool
    {
        return $user->hasPermissionTo('financial.payments.create');
    }

    public function allocatePayment(User $user): bool
    {
        return $user->hasPermissionTo('financial.payments.allocate');
    }

    // --- Créditos ---

    public function viewCredit(User $user): bool
    {
        return $user->hasPermissionTo('financial.credits.view');
    }

    public function createCredit(User $user): bool
    {
        return $user->hasPermissionTo('financial.credits.create');
    }

    // --- Débitos ---

    public function viewDebit(User $user): bool
    {
        return $user->hasPermissionTo('financial.debits.view');
    }

    public function createDebit(User $user): bool
    {
        return $user->hasPermissionTo('financial.debits.create');
    }

    // --- Ajustes / reversiones ---

    public function viewAdjustment(User $user): bool
    {
        return $user->hasPermissionTo('financial.adjustments.view');
    }

    public function createAdjustment(User $user): bool
    {
        return $user->hasPermissionTo('financial.adjustments.create');
    }
}
