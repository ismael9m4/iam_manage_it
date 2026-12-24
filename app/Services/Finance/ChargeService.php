<?php

namespace App\Services\Finance;

use App\Enums\FinancialMovementType;
use App\Models\Affiliation;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Cargos (D014). Un cargo = movimiento type=charge (deuda, signo +).
 * Su estado visible (pending/partial/paid) es cache derivado de allocations.
 * Cuotas de afiliación: generación idempotente vía índice único parcial (D013, #86).
 */
class ChargeService
{
    public function __construct(
        private readonly FinancialLedger $ledger,
        private readonly FinancialStateEngine $stateEngine,
    ) {}

    /**
     * Cargo manual (deuda). Devuelve el movimiento creado.
     */
    public function createManual(
        Client $client,
        float $amount,
        string $concept,
        array $data = [],
        ?User $user = null,
        ?string $idempotencyKey = null,
    ): FinancialMovement {
        return DB::transaction(function () use ($client, $amount, $concept, $data, $user, $idempotencyKey) {
            $movement = $this->ledger->create($client, FinancialMovementType::Charge, $amount, [
                ...$data,
                'concept' => $concept,
                'idempotency_key' => $idempotencyKey,
                'created_by' => $user?->id,
            ]);

            if ($movement->wasRecentlyCreated) {
                AuditLogger::log(
                    action: 'financial.charge.created',
                    module: 'financial',
                    subject: $movement,
                    valuesAfter: $movement->getAttributes(),
                    reason: 'Cargo registrado',
                    request: request(),
                );
                $this->stateEngine->recompute($client, 'Cargo registrado', $user);
            }

            return $movement;
        });
    }

    /**
     * Genera la cuota de membresía de una afiliación activa para un período (idempotente, #86).
     * El índice único parcial (affiliation_id, period_year, period_month) WHERE subtype='membership_fee'
     * impide duplicar aunque el scheduler se reejecute (se devuelve la cuota ya existente).
     */
    public function generateMembershipFee(
        Affiliation $affiliation,
        int $year,
        int $month,
        ?User $user = null,
    ): ?FinancialMovement {
        // Solo afiliaciones contractualmente activas generan cuotas.
        if ($affiliation->status->value !== 'active') {
            return null;
        }

        $existing = FinancialMovement::where('affiliation_id', $affiliation->id)
            ->where('type', FinancialMovementType::Charge->value)
            ->where('subtype', 'membership_fee')
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->first();

        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($affiliation, $year, $month, $user) {
                $client = $affiliation->client;

                $movement = $this->ledger->create($client, FinancialMovementType::Charge, (float) $affiliation->monthly_amount, [
                    'concept' => 'Cuota de membresía '.sprintf('%04d-%02d', $year, $month),
                    'subtype' => 'membership_fee',
                    'affiliation_id' => $affiliation->id,
                    'period_year' => $year,
                    'period_month' => $month,
                    'due_date' => $this->dueDateFor($affiliation, $year, $month),
                    'created_by' => $user?->id,
                ]);

                AuditLogger::log(
                    action: 'financial.charge.created',
                    module: 'financial',
                    subject: $movement,
                    valuesAfter: $movement->getAttributes(),
                    reason: 'Cuota de membresía generada',
                    request: request(),
                );
                $this->stateEngine->recompute($client, 'Cuota de membresía generada', $user);

                return $movement;
            });
        } catch (QueryException $e) {
            // Carrera por el índice único parcial → devolver la cuota existente.
            $existing = FinancialMovement::where('affiliation_id', $affiliation->id)
                ->where('type', FinancialMovementType::Charge->value)
                ->where('subtype', 'membership_fee')
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->first();

            return $existing ?? throw $e;
        }
    }

    protected function dueDateFor(Affiliation $affiliation, int $year, int $month): string
    {
        $day = min(max((int) $affiliation->billing_day, 1), 28);

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}
