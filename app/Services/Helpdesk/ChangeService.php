<?php

namespace App\Services\Helpdesk;

use App\Enums\ChangeRisk;
use App\Enums\ChangeStatus;
use App\Models\ChangeRequest;
use App\Models\DocumentSequence;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Gestión de cambios (Fase 10, D085): aprobación auditable, riesgo alto sólo admin. */
class ChangeService
{
    /** @param array<string, mixed> $data */
    public function create(array $data, ?User $actor = null): ChangeRequest
    {
        return DB::transaction(function () use ($data, $actor) {
            DocumentSequence::firstOrCreate(['prefix' => 'CHG'], ['next_number' => 1]);

            $change = ChangeRequest::create([
                'number' => DocumentSequence::generateFor('CHG'),
                'ticket_id' => ! empty($data['ticket_id']) ? (int) $data['ticket_id'] : null,
                'request_id' => ! empty($data['request_id']) ? (int) $data['request_id'] : null,
                'client_id' => ! empty($data['client_id']) ? (int) $data['client_id'] : null,
                'site_id' => ! empty($data['site_id']) ? (int) $data['site_id'] : null,
                'equipment_id' => ! empty($data['equipment_id']) ? (int) $data['equipment_id'] : null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'risk' => $data['risk'] ?? ChangeRisk::Low->value,
                'status' => ChangeStatus::Pending,
                'requested_by' => $actor?->id,
            ]);

            AuditLogger::logActor('changes.created', 'changes', $change, $actor, [
                'number' => $change->number,
                'risk' => $change->risk->value,
            ]);

            return $change;
        });
    }

    public function decide(ChangeRequest $change, ChangeStatus $to, ?User $actor = null, ?string $reason = null): ChangeRequest
    {
        if ($change->status->isTerminal() || ! in_array($to, [ChangeStatus::Approved, ChangeStatus::Rejected], true)) {
            throw ValidationException::withMessages(['status' => 'Decisión no permitida para este cambio.']);
        }

        $this->assertCanApprove($change, $actor);

        return DB::transaction(function () use ($change, $to, $actor, $reason) {
            $change->status = $to;
            $change->approved_by = $actor?->id;
            $change->approved_at = now();
            $change->rejection_reason = $to === ChangeStatus::Rejected ? $reason : null;
            $change->save();

            AuditLogger::logActor('changes.decided', 'changes', $change, $actor, [
                'status' => $to->value,
            ], $reason);

            return $change;
        });
    }

    public function implement(ChangeRequest $change, ?User $actor = null): ChangeRequest
    {
        if ($change->status !== ChangeStatus::Approved) {
            throw ValidationException::withMessages(['status' => 'Sólo se puede implementar un cambio aprobado.']);
        }

        return DB::transaction(function () use ($change, $actor) {
            $change->status = ChangeStatus::Implemented;
            $change->implemented_at = now();
            $change->save();

            AuditLogger::logActor('changes.implemented', 'changes', $change, $actor, [
                'equipment_id' => $change->equipment_id,
                'site_id' => $change->site_id,
            ]);

            return $change;
        });
    }

    /** Regla documentada: riesgo ALTO requiere administrador (D085). */
    protected function assertCanApprove(ChangeRequest $change, ?User $actor): void
    {
        if ($change->risk !== ChangeRisk::High) {
            return;
        }

        // Sin actor identificado (p. ej. un proceso) nunca se aprueba riesgo alto.
        if ($actor && ($actor->hasRole('super_admin') || $actor->hasRole('admin'))) {
            return;
        }

        throw new AuthorizationException('Los cambios de riesgo alto requieren aprobación de un administrador.');
    }
}
