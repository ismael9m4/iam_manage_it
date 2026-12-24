<?php

namespace App\Services\Finance;

use App\Enums\ChargeStatus;
use App\Models\FinancialMovement;
use App\Models\PaymentAllocation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Asignaciones de pagos/créditos a cargos (D019 aplicado a finanzas, D013).
 *
 * - Append-only: corrige una asignación errónea con una fila de reversión (nunca delete).
 * - Concurrencia: locks pesimistas `SELECT ... FOR UPDATE` sobre fuente y cargo dentro de la
 *   transacción (orden fijo fuente→cargo) para impedir sobre-asignación (invariantes D013).
 * - El estado derivado del cargo (pending/partial/paid) se recalcula en la misma transacción (D014).
 */
class AllocationService
{
    public function __construct(
        private readonly FinancialStateEngine $stateEngine,
    ) {}

    /**
     * Asigna `amount` de un movimiento fuente (payment/credit) contra un cargo (charge).
     *
     * @throws \LogicException si no hay disponible en la fuente o en el cargo.
     */
    public function allocate(
        FinancialMovement $source,
        FinancialMovement $charge,
        float $amount,
        ?User $user = null,
        ?string $notes = null,
    ): PaymentAllocation {
        if (! $source->type->isAllocatableSource()) {
            throw new \LogicException('Solo pagos o créditos pueden asignarse a cargos.');
        }

        if (! $charge->isCharge()) {
            throw new \LogicException('Las asignaciones solo pueden dirigirse a cargos (type=charge).');
        }

        if ($amount <= 0) {
            throw new \InvalidArgumentException('El monto a asignar debe ser mayor a cero.');
        }

        return DB::transaction(function () use ($source, $charge, $amount, $user, $notes) {
            // Locks pesimistas en orden fijo (fuente → cargo) para evitar deadlocks.
            $lockedSource = FinancialMovement::lockForUpdate()->findOrFail($source->id);
            $lockedCharge = FinancialMovement::lockForUpdate()->findOrFail($charge->id);

            $availableSource = $this->availableOnSource($lockedSource);
            if ($amount > $availableSource) {
                throw new \LogicException(
                    sprintf('No hay suficiente crédito disponible en la fuente (disponible: %.2f).', $availableSource)
                );
            }

            $remainingCharge = $this->remainingOnCharge($lockedCharge);
            if ($amount > $remainingCharge) {
                throw new \LogicException(
                    sprintf('El cargo no admite ese monto (restante: %.2f).', $remainingCharge)
                );
            }

            $allocation = PaymentAllocation::create([
                'charge_movement_id' => $charge->id,
                'source_movement_id' => $source->id,
                'amount' => $amount,
                'allocated_by' => $user?->id,
                'allocated_at' => now(),
                'notes' => $notes,
                'created_at' => now(),
            ]);

            $this->recomputeChargeStatus($lockedCharge);
            $this->stateEngine->recompute($lockedCharge->client, 'Asignación de pago', $user);

            AuditLogger::log(
                action: 'financial.allocation.created',
                module: 'financial',
                subject: $allocation,
                valuesAfter: $allocation->getAttributes(),
                reason: 'Asignación de pago a cargo',
                request: request(),
            );

            return $allocation;
        });
    }

    /**
     * Revierte una asignación (append-only): crea una fila de reversión que referencia a la
     * original; la asignación original se conserva. Recalcula estado del cargo y del cliente.
     */
    public function reverse(
        PaymentAllocation $allocation,
        ?string $reason = null,
        ?User $user = null,
    ): PaymentAllocation {
        return DB::transaction(function () use ($allocation, $reason, $user) {
            // Locks en orden fijo (fuente → cargo).
            $charge = FinancialMovement::lockForUpdate()->findOrFail($allocation->charge_movement_id);
            FinancialMovement::lockForUpdate()->findOrFail($allocation->source_movement_id);

            $reversal = PaymentAllocation::create([
                'charge_movement_id' => $charge->id,
                'source_movement_id' => $allocation->source_movement_id,
                'amount' => $allocation->amount,
                'allocated_by' => $user?->id,
                'allocated_at' => now(),
                'notes' => $reason,
                'reverses_allocation_id' => $allocation->id,
                'created_at' => now(),
            ]);

            $this->recomputeChargeStatus($charge);
            $this->stateEngine->recompute($charge->client, 'Reversión de asignación', $user);

            AuditLogger::log(
                action: 'financial.allocation.reversed',
                module: 'financial',
                subject: $allocation,
                valuesAfter: $reversal->getAttributes(),
                reason: $reason,
                request: request(),
            );

            return $reversal;
        });
    }

    /**
     * Crédito disponible de la fuente = |amount| − Σ(allocations no revertidas de la fuente).
     */
    public function availableOnSource(FinancialMovement $source): float
    {
        $used = (float) $source->sourceAllocations()
            ->active()
            ->sum('amount');

        return abs((float) $source->amount) - $used;
    }

    /**
     * Restante del cargo = amount − Σ(allocations no revertidas del cargo).
     */
    public function remainingOnCharge(FinancialMovement $charge): float
    {
        $used = (float) $charge->allocations()
            ->active()
            ->sum('amount');

        return (float) $charge->amount - $used;
    }

    /**
     * Recalcula la caché del estado del cargo (D014) desde allocations no revertidas.
     */
    public function recomputeChargeStatus(FinancialMovement $charge): ChargeStatus
    {
        $used = (float) $charge->allocations()->active()->sum('amount');

        $status = match (true) {
            $used >= (float) $charge->amount => ChargeStatus::Paid,
            $used > 0 => ChargeStatus::Partial,
            default => ChargeStatus::Pending,
        };

        $charge->setChargeStatusCache($status);

        return $status;
    }
}
