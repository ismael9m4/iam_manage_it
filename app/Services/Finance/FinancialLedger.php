<?php

namespace App\Services\Finance;

use App\Enums\ChargeStatus;
use App\Enums\FinancialMovementType;
use App\Models\Client;
use App\Models\FinancialMovement;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

/**
 * Ledger financiero INMUTABLE (D012/D013/D016).
 * Único punto de creación de movimientos; centraliza el signo por tipo (D013) e idempotencia.
 * Jamás UPDATE/DELETE: las correcciones se hacen con un nuevo movimiento vinculado.
 */
class FinancialLedger
{
    /**
     * Crea un movimiento financiero inmutable.
     *
     * @param  int|float  $amount  Magnitud (positiva) o con signo para adjustment.
     */
    public function create(
        Client $client,
        FinancialMovementType $type,
        int|float $amount,
        array $data = [],
    ): FinancialMovement {
        $signed = match ($type) {
            FinancialMovementType::Charge,
            FinancialMovementType::Debit,
            FinancialMovementType::Refund => abs((float) $amount),
            FinancialMovementType::Payment,
            FinancialMovementType::Credit => -abs((float) $amount),
            FinancialMovementType::Adjustment => (float) $amount, // signo explícito (±)
        };

        if ($signed == 0) {
            throw new \InvalidArgumentException('El importe de un movimiento no puede ser cero.');
        }

        $concept = $data['concept'] ?? throw new \InvalidArgumentException('Falta el concepto del movimiento.');

        $payload = array_merge($data, [
            'client_id' => $client->id,
            'type' => $type->value,
            'amount' => $signed,
            'concept' => $concept,
            'occurred_at' => $data['occurred_at'] ?? now(),
            'created_by' => $data['created_by'] ?? optional($data['actor'] ?? null)->id,
        ]);
        unset($payload['actor']);

        // Caché inicial del estado del cargo (D014).
        if ($type === FinancialMovementType::Charge) {
            $payload['charge_status'] = $payload['charge_status'] ?? ChargeStatus::Pending->value;
        }

        if (! empty($data['idempotency_key'])) {
            $existing = FinancialMovement::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        try {
            return FinancialMovement::create($payload);
        } catch (QueryException $e) {
            // Reintento/retry concurrente con la misma idempotency key → devolver la ya creada.
            if (! empty($payload['idempotency_key'])) {
                $existing = FinancialMovement::where('idempotency_key', $payload['idempotency_key'])->first();
                if ($existing) {
                    return $existing;
                }
            }

            throw $e;
        }
    }

    /**
     * Genera una idempotency key aleatoria (uuid) para usarse en requests/retries.
     */
    public static function newIdempotencyKey(): string
    {
        return (string) Str::uuid();
    }
}
