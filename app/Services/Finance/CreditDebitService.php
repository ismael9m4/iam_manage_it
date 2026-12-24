<?php

namespace App\Services\Finance;

use App\Enums\FinancialMovementType;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Créditos, débitos y ajustes/reversiones (D013, STATE-MACHINES FinancialMovement).
 * - credit: tipo credit (signo −, disminuye deuda).
 * - debit: tipo debit (signo +, aumenta deuda autorizada).
 * - adjustment/reversal: movimiento correctivo con `corrects_movement_id` + `correction_kind`.
 * Jamás se muta ni elimina un movimiento original.
 */
class CreditDebitService
{
    public function __construct(
        private readonly FinancialLedger $ledger,
        private readonly FinancialStateEngine $stateEngine,
    ) {}

    /**
     * Crédito / nota de crédito (bonificación, descuento).
     */
    public function credit(
        Client $client,
        float $amount,
        string $concept,
        ?string $subtype = null,
        ?User $user = null,
        ?string $idempotencyKey = null,
    ): FinancialMovement {
        return $this->createTyped($client, FinancialMovementType::Credit, $amount, $concept, $subtype, $user, $idempotencyKey, 'financial.credit.created', 'Crédito registrado');
    }

    /**
     * Débito / nota de débito (recargo autorizado).
     */
    public function debit(
        Client $client,
        float $amount,
        string $concept,
        ?string $subtype = null,
        ?User $user = null,
        ?string $idempotencyKey = null,
    ): FinancialMovement {
        return $this->createTyped($client, FinancialMovementType::Debit, $amount, $concept, $subtype, $user, $idempotencyKey, 'financial.debit.created', 'Débito registrado');
    }

    /**
     * Movimiento correctivo (ajuste/reversión) vinculado a un movimiento original.
     * `signedAmount` es el signo del ajuste (positivo o negativo) y JAMÁS se modifica el original.
     */
    public function adjust(
        Client $client,
        float $signedAmount,
        string $concept,
        ?FinancialMovement $original = null,
        string $correctionKind = 'adjustment',
        ?string $reason = null,
        ?User $user = null,
        ?string $idempotencyKey = null,
    ): FinancialMovement {
        if ($signedAmount == 0) {
            throw new \InvalidArgumentException('El ajuste no puede ser cero.');
        }

        return DB::transaction(function () use ($client, $signedAmount, $concept, $original, $correctionKind, $reason, $user, $idempotencyKey) {
            $movement = $this->ledger->create($client, FinancialMovementType::Adjustment, $signedAmount, [
                'concept' => $concept,
                'corrects_movement_id' => $original?->id,
                'correction_kind' => $correctionKind,
                'idempotency_key' => $idempotencyKey,
                'created_by' => $user?->id,
            ]);

            AuditLogger::log(
                action: 'financial.adjustment.created',
                module: 'financial',
                subject: $movement,
                valuesBefore: $original ? ['id' => $original->id, 'amount' => $original->amount] : null,
                valuesAfter: $movement->getAttributes(),
                reason: $reason,
                request: request(),
            );
            $this->stateEngine->recompute($client, $reason, $user);

            return $movement;
        });
    }

    /**
     * Devuelve el signo correcto de un movimiento por tipo (para la UI: Debe/Haber).
     */
    public static function signedAmount(FinancialMovement $movement): float
    {
        return (float) $movement->amount;
    }

    private function createTyped(
        Client $client,
        FinancialMovementType $type,
        float $amount,
        string $concept,
        ?string $subtype,
        ?User $user,
        ?string $idempotencyKey,
        string $auditAction,
        string $auditReason,
    ): FinancialMovement {
        return DB::transaction(function () use ($client, $type, $amount, $concept, $subtype, $user, $idempotencyKey, $auditAction, $auditReason) {
            $movement = $this->ledger->create($client, $type, $amount, [
                'concept' => $concept,
                'subtype' => $subtype,
                'idempotency_key' => $idempotencyKey,
                'created_by' => $user?->id,
            ]);

            AuditLogger::log(
                action: $auditAction,
                module: 'financial',
                subject: $movement,
                valuesAfter: $movement->getAttributes(),
                reason: $auditReason,
                request: request(),
            );
            $this->stateEngine->recompute($client, $auditReason, $user);

            return $movement;
        });
    }
}
