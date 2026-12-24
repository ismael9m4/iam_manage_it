<?php

namespace App\Services;

use App\Enums\AffiliationStatus;
use App\Models\Affiliation;
use App\Models\AffiliationStatusHistory;
use App\Models\Client;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de dominio de afiliaciones (D022, D023).
 *
 * - D022: solo estados contractuales (sin "morosa"); las transiciones se validan en backend.
 * - D023: `monthly_amount` se congela al contratar; cambiar el precio del plan NO lo modifica.
 * - Histórico: cada transición se registra en affiliation_status_histories y se audita (D016).
 */
class AffiliationService
{
    public function create(Client $client, Plan $plan, array $data, ?User $user = null): Affiliation
    {
        $validated = Validator::make($data, $this->rules($plan))->validate();

        // D01/D02/D07 (F9-C): documento SÍNCRONO del cliente (no snapshot editable).
        [$documentType, $affiliationNumber] = $this->resolveDocument($client, $validated['document_type'] ?? null);

        return DB::transaction(function () use ($client, $plan, $validated, $user, $documentType, $affiliationNumber) {
            $affiliation = $client->affiliations()->create([
                'client_id' => $client->id,
                'plan_id' => $plan->id,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'status' => AffiliationStatus::Active->value,
                // HISTÓRICO congelado (D023): nunca leer el precio actual del plan aquí después.
                'monthly_amount' => $plan->monthly_price,
                'billing_frequency' => $validated['billing_frequency'],
                'charging_mode' => $validated['charging_mode'],
                'billing_day' => $validated['billing_day'],
                'early_payment_discount_pct' => $validated['early_payment_discount_pct'] ?? null,
                'late_surcharge_pct' => $validated['late_surcharge_pct'] ?? null,
                'document_type' => $documentType,
                'affiliation_number' => $affiliationNumber,
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->recordStatusTransition($affiliation, null, AffiliationStatus::Active, null, $user);

            AuditLogger::log(
                action: 'affiliations.affiliation.created',
                module: 'affiliations',
                subject: $affiliation,
                valuesAfter: $affiliation->getAttributes(),
                reason: 'Alta de afiliación',
                request: request(),
            );

            return $affiliation;
        });
    }

    /**
     * @throws \LogicException si la transición no es válida (STATE-MACHINES.md).
     */
    public function changeStatus(
        Affiliation $affiliation,
        AffiliationStatus $to,
        ?string $reason = null,
        ?User $user = null,
        ?Plan $plan = null,
    ): Affiliation {
        $from = $affiliation->status;

        if (! $from->canTransitionTo($to)) {
            throw new \LogicException(
                sprintf('Transición de estado inválida de %s a %s', $from->value, $to->value)
            );
        }

        return DB::transaction(function () use ($affiliation, $from, $to, $reason, $user) {
            $affiliation->update(['status' => $to->value, 'end_date' => $this->endDateFor($to, $affiliation->end_date)]);

            $this->recordStatusTransition($affiliation, $from, $to, $reason, $user);

            AuditLogger::log(
                action: 'affiliations.affiliation.status_changed',
                module: 'affiliations',
                subject: $affiliation,
                valuesBefore: ['status' => $from->value],
                valuesAfter: ['status' => $to->value],
                reason: $reason,
                request: request(),
            );

            return $affiliation;
        });
    }

    protected function endDateFor(AffiliationStatus $to, ?string $currentEnd): ?string
    {
        if ($to === AffiliationStatus::Finished && ! $currentEnd) {
            return now()->toDateString();
        }

        return $currentEnd;
    }

    protected function recordStatusTransition(
        Affiliation $affiliation,
        ?AffiliationStatus $from,
        AffiliationStatus $to,
        ?string $reason,
        ?User $user,
    ): void {
        AffiliationStatusHistory::create([
            'affiliation_id' => $affiliation->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'reason' => $reason,
            'user_id' => $user?->id,
        ]);
    }

    /**
     * Edición de datos contractuales (POST-F9 #3). Campos NO editables por dominio:
     *  - client_id / plan_id: cambiar plan = cancelar + nueva afiliación (D047 multi-afiliación).
     *  - monthly_amount: CONGELADO al contratar (D023): nunca se re-deriva del plan.
     *  - affiliation_number: derivado del documento del cliente (D02/D07, F9-C); no texto libre.
     *  - status: solo vía changeStatus (STATE-MACHINES.md).
     * document_type opcional: si se cambia, se re-resuelve el documento síncrono del cliente.
     *
     * @throws ValidationException si el documento pedido no existe o no corresponde.
     */
    public function update(Affiliation $affiliation, array $data, ?User $user = null): Affiliation
    {
        $validated = Validator::make($data, $this->updateRules())->validate();

        return DB::transaction(function () use ($affiliation, $validated) {
            $old = $affiliation->getAttributes();

            $changes = array_intersect_key($validated, array_flip([
                'start_date', 'end_date',
                'billing_frequency', 'charging_mode', 'billing_day',
                'early_payment_discount_pct', 'late_surcharge_pct',
                'document_type', 'notes',
            ]));

            if (isset($validated['document_type'])) {
                [$documentType, $affiliationNumber] = $this->resolveDocument($affiliation->client, $validated['document_type']);
                $changes['document_type'] = $documentType;
                $changes['affiliation_number'] = $affiliationNumber;
            }

            $affiliation->update($changes);

            AuditLogger::log(
                action: 'affiliations.affiliation.updated',
                module: 'affiliations',
                subject: $affiliation,
                valuesBefore: $old,
                valuesAfter: $affiliation->getAttributes(),
                reason: 'Modificación de afiliación',
                request: request(),
            );

            return $affiliation;
        });
    }

    /**
     * Baja de afiliación = ELIMINACIÓN LÓGICA vía estado cancelled (POST-F9 #3).
     * Nunca físicamente: los movimientos financieros y el historial dependen de la
     * afiliación; un borrado dejaría huérfanos/mutilaría la trazabilidad (D016).
     */
    public function destroy(Affiliation $affiliation, ?User $user = null): Affiliation
    {
        if ($affiliation->status->isTerminal()) {
            throw new \LogicException('La afiliación ya está cancelada o finalizada: no hay nada que dar de baja.');
        }

        return $this->changeStatus(
            $affiliation,
            AffiliationStatus::Cancelled,
            'Baja de afiliación (cancelación desde el módulo de afiliaciones)',
            $user,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function updateRules(): array
    {
        return [
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'billing_frequency' => ['required', Rule::in(['monthly', 'quarterly', 'semiannual', 'annual'])],
            'charging_mode' => ['required', Rule::in(['advance', 'due'])],
            'billing_day' => ['required', 'integer', 'between:1,31'],
            'early_payment_discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'late_surcharge_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'document_type' => ['nullable', Rule::in(['dni', 'cuit'])],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(Plan $plan): array
    {
        return [
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'billing_frequency' => ['required', Rule::in(['monthly', 'quarterly', 'semiannual', 'annual'])],
            'charging_mode' => ['required', Rule::in(['advance', 'due'])],
            'billing_day' => ['required', 'integer', 'between:1,31'],
            'early_payment_discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'late_surcharge_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'document_type' => ['nullable', Rule::in(['dni', 'cuit'])],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * D01/D07 (F9-C): resuelve el documento SÍNCRONO del cliente para la afiliación.
     * - Empresa  → CUIT obligatorio.
     * - Persona  → DNI salvo que se elija CUIT (D05); bloquea si no posee el documento.
     *
     * @return array{0: string, 1: string} [document_type, affiliation_number]
     *
     * @throws ValidationException
     */
    protected function resolveDocument(Client $client, ?string $preferred): array
    {
        if ($client->isCompany()) {
            if ($preferred !== null && $preferred !== 'cuit') {
                throw ValidationException::withMessages([
                    'document_type' => 'Para empresas el documento de afiliación es CUIT.',
                ]);
            }

            $number = DocumentNormalizer::normalizeCuit($client->cuit);

            if ($number === null) {
                throw ValidationException::withMessages([
                    'document_type' => 'El cliente empresa no tiene CUIT cargado: no puede afiliarse.',
                ]);
            }

            return ['cuit', $number];
        }

        $hasDni = filled(DocumentNormalizer::normalizeDni($client->dni));
        $hasCuit = filled(DocumentNormalizer::normalizeCuit($client->cuit));

        if (! $hasDni && ! $hasCuit) {
            throw ValidationException::withMessages([
                'document_type' => 'El cliente no tiene DNI ni CUIT cargados: no puede afiliarse.',
            ]);
        }

        if ($preferred === 'cuit') {
            if (! $hasCuit) {
                throw ValidationException::withMessages([
                    'document_type' => 'El cliente no tiene CUIT cargado para usar en la afiliación.',
                ]);
            }

            return ['cuit', DocumentNormalizer::normalizeCuit($client->cuit)];
        }

        if ($preferred === 'dni') {
            if (! $hasDni) {
                throw ValidationException::withMessages([
                    'document_type' => 'El cliente no tiene DNI cargado para usar en la afiliación.',
                ]);
            }

            return ['dni', DocumentNormalizer::normalizeDni($client->dni)];
        }

        // Sin preferencia: prioriza DNI; si solo tiene CUIT, usa CUIT.
        if ($hasDni) {
            return ['dni', DocumentNormalizer::normalizeDni($client->dni)];
        }

        return ['cuit', DocumentNormalizer::normalizeCuit($client->cuit)];
    }

    /**
     * D08 (F9-C): sincroniza el N.º de afiliación con el documento vigente del cliente
     * cuando este cambia dni/cuit. Solo afecta afiliaciones cuyo document_type coincide
     * con la dimensión modificada; cada cambio se audita (append-only).
     */
    public function syncClientDocuments(Client $client, ?User $user = null): void
    {
        $client->affiliations()
            ->whereNotNull('document_type')
            ->get()
            ->each(function (Affiliation $affiliation) use ($client) {
                $current = $affiliation->document_type === 'cuit'
                    ? DocumentNormalizer::normalizeCuit($client->cuit)
                    : DocumentNormalizer::normalizeDni($client->dni);

                if ($affiliation->affiliation_number === $current) {
                    return;
                }

                $old = $affiliation->affiliation_number;
                $affiliation->update(['affiliation_number' => $current]);

                AuditLogger::log(
                    action: 'affiliations.affiliation.document_synced',
                    module: 'affiliations',
                    subject: $affiliation,
                    valuesBefore: ['affiliation_number' => $old],
                    valuesAfter: ['affiliation_number' => $current],
                    reason: 'Sincronización automática del documento por modificación del cliente',
                    request: request(),
                );
            });
    }
}
