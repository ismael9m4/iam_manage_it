<?php

namespace App\Services\Finance;

use App\Enums\FinancialMovementType;
use App\Enums\RefundReasonCategory;
use App\Enums\RefundStatus;
use App\Models\Client;
use App\Models\Refund;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Reintegros (STATE-MACHINES Refund, D021).
 * Flujo: pending → approved → executed (o rejected/cancelled).
 * `execute()` es ATÓMICO con la creación del movimiento financiero type=refund (signo +, D013)
 * y verifica crédito disponible suficiente.
 * El pago original jamás se modifica ni elimina.
 */
class RefundService
{
    public function __construct(
        private readonly FinancialLedger $ledger,
        private readonly BalanceService $balance,
        private readonly FinancialStateEngine $stateEngine,
    ) {}

    public function create(
        Client $client,
        float $amount,
        RefundReasonCategory $category,
        string $reason,
        ?User $user = null,
        ?string $idempotencyKey = null,
    ): Refund {
        $this->assertPositive($amount);

        if ($idempotencyKey) {
            $existing = Refund::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($client, $amount, $category, $reason, $user, $idempotencyKey) {
            try {
                $refund = Refund::create([
                    'client_id' => $client->id,
                    'amount' => $amount,
                    'reason_category' => $category->value,
                    'reason' => $reason,
                    'status' => RefundStatus::Pending->value,
                    'requested_by' => $user?->id,
                    'idempotency_key' => $idempotencyKey,
                ]);
            } catch (QueryException $e) {
                // Replay concurrente: la solicitud ya existe.
                if ($idempotencyKey) {
                    $existing = Refund::where('idempotency_key', $idempotencyKey)->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                throw $e;
            }

            AuditLogger::log(
                action: 'financial.refund.created',
                module: 'financial',
                subject: $refund,
                valuesAfter: $refund->getAttributes(),
                reason: 'Solicitud de reintegro',
                request: request(),
            );

            return $refund;
        });
    }

    public function approve(Refund $refund, ?User $user = null): Refund
    {
        return $this->transition($refund, RefundStatus::Approved, 'financial.refund.approved', 'Reintegro aprobado', $user);
    }

    public function reject(Refund $refund, string $reason, ?User $user = null): Refund
    {
        $refund = $this->transition($refund, RefundStatus::Rejected, 'financial.refund.rejected', 'Reintegro rechazado', $user);
        $refund->forceFill(['rejected_reason' => $reason])->save();

        return $refund;
    }

    public function cancel(Refund $refund, string $reason, ?User $user = null): Refund
    {
        $refund = $this->transition($refund, RefundStatus::Cancelled, 'financial.refund.cancelled', 'Reintegro cancelado', $user);
        $refund->forceFill(['cancelled_reason' => $reason])->save();

        return $refund;
    }

    /**
     * Ejecuta el reintegro: ATÓMICO con la creación del movimiento financiero type=refund (+).
     * Requiere crédito disponible suficiente (D013).
     */
    public function execute(Refund $refund, ?User $user = null): Refund
    {
        if (! $refund->status->canTransitionTo(RefundStatus::Executed)) {
            throw new \LogicException('Solo un reintegro aprobado puede ejecutarse.');
        }

        return DB::transaction(function () use ($refund, $user) {
            $client = $refund->client;

            $available = $this->balance->creditoDisponible($client);
            if ((float) $refund->amount > $available) {
                throw new \LogicException(
                    sprintf('Crédito disponible insuficiente (disponible: %.2f).', $available)
                );
            }

            $movement = $this->ledger->create($client, FinancialMovementType::Refund, (float) $refund->amount, [
                'concept' => 'Reintegro '.($refund->reference ? '#'.$refund->reference : '#'.$refund->id),
                'refund_id' => $refund->id,
                'created_by' => $user?->id,
            ]);

            $refund->forceFill([
                'status' => RefundStatus::Executed->value,
                'executed_by' => $user?->id,
                'executed_at' => now(),
                'movement_id' => $movement->id,
            ])->save();

            AuditLogger::log(
                action: 'financial.refund.executed',
                module: 'financial',
                subject: $refund,
                valuesAfter: $refund->getAttributes(),
                reason: 'Reintegro ejecutado',
                request: request(),
            );
            $this->stateEngine->recompute($client, 'Reintegro ejecutado', $user);

            return $refund;
        });
    }

    private function transition(Refund $refund, RefundStatus $to, string $action, string $reason, ?User $user): Refund
    {
        $from = $refund->status;
        if (! $from->canTransitionTo($to)) {
            throw new \LogicException(
                sprintf('Transición de reintegro inválida de %s a %s', $from->value, $to->value)
            );
        }

        switch ($to) {
            case RefundStatus::Approved:
                $fill = ['status' => $to->value, 'approved_by' => $user?->id, 'approved_at' => now()];
                break;
            case RefundStatus::Rejected:
                $fill = ['status' => $to->value];
                break;
            case RefundStatus::Cancelled:
                $fill = ['status' => $to->value];
                break;
            default:
                $fill = ['status' => $to->value];
        }

        $refund->forceFill($fill)->save();

        AuditLogger::log(
            action: $action,
            module: 'financial',
            subject: $refund,
            valuesBefore: ['status' => $from->value],
            valuesAfter: ['status' => $to->value],
            reason: $reason,
            request: request(),
        );

        return $refund;
    }

    private function assertPositive(float $amount): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('El importe del reintegro debe ser mayor a cero.');
        }
    }
}
