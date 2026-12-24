<?php

namespace App\Services\Finance;

use App\Enums\FinancialMovementType;
use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\FinancialMovement;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pagos (D013). Un pago = movimiento type=payment (dinero entrante, signo −).
 * El monto total recibido queda en el saldo; la aplicación a cargos se hace aparte
 * vía AllocationService (lo "no aplicado" permanece como saldo a favor).
 * Comprobante: PAY-XXXXXXX (D017, document_sequences).
 */
class PaymentService
{
    public function __construct(
        private readonly FinancialLedger $ledger,
        private readonly FinancialStateEngine $stateEngine,
    ) {}

    public function create(
        Client $client,
        float $amount,
        string $concept,
        array $data = [],
        ?User $user = null,
        ?string $idempotencyKey = null,
    ): FinancialMovement {
        return DB::transaction(function () use ($client, $amount, $concept, $data, $user, $idempotencyKey) {
            $reference = $data['reference'] ?? DocumentSequence::generateFor('PAY');

            $movement = $this->ledger->create($client, FinancialMovementType::Payment, $amount, [
                ...$data,
                'concept' => $concept,
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
                'created_by' => $user?->id,
            ]);

            if ($movement->wasRecentlyCreated) {
                AuditLogger::log(
                    action: 'financial.payment.created',
                    module: 'financial',
                    subject: $movement,
                    valuesAfter: $movement->getAttributes(),
                    reason: 'Pago registrado ('.$reference.')',
                    request: request(),
                );
                $this->stateEngine->recompute($client, 'Pago registrado', $user);
            }

            return $movement;
        });
    }

    /**
     * Métodos de pago activos para el formulario.
     *
     * @return Collection<int, PaymentMethod>
     */
    public function activeMethods()
    {
        return PaymentMethod::where('active', true)->orderBy('name')->get();
    }
}
