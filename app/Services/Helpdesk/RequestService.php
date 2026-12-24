<?php

namespace App\Services\Helpdesk;

use App\Enums\RequestStatus;
use App\Models\DocumentSequence;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestService
{
    /** @param array<string, mixed> $data */
    public function create(array $data, ?User $actor = null): ServiceRequest
    {
        return DB::transaction(function () use ($data, $actor) {
            DocumentSequence::firstOrCreate(['prefix' => 'REQ'], ['next_number' => 1]);

            $request = ServiceRequest::create([
                'number' => DocumentSequence::generateFor('REQ'),
                'ticket_id' => ! empty($data['ticket_id']) ? (int) $data['ticket_id'] : null,
                'client_id' => ! empty($data['client_id']) ? (int) $data['client_id'] : null,
                'site_id' => ! empty($data['site_id']) ? (int) $data['site_id'] : null,
                'type' => $data['type'],
                'description' => $data['description'],
                'status' => RequestStatus::Pending,
                'requested_by' => $actor?->id,
            ]);

            AuditLogger::logActor('requests.created', 'requests', $request, $actor, ['number' => $request->number]);

            return $request;
        });
    }

    public function decide(ServiceRequest $request, RequestStatus $to, ?User $actor = null, ?string $reason = null): ServiceRequest
    {
        if ($request->status->isTerminal() || ! in_array($to, [RequestStatus::Approved, RequestStatus::Rejected], true)) {
            throw ValidationException::withMessages(['status' => 'Decisión no permitida para esta solicitud.']);
        }

        return DB::transaction(function () use ($request, $to, $actor, $reason) {
            $request->status = $to;
            $request->approved_by = $actor?->id;
            $request->approved_at = now();
            $request->rejection_reason = $to === RequestStatus::Rejected ? $reason : null;
            $request->save();

            AuditLogger::logActor('requests.decided', 'requests', $request, $actor, [
                'status' => $to->value,
            ], $reason);

            return $request;
        });
    }

    public function implement(ServiceRequest $request, ?User $actor = null): ServiceRequest
    {
        if ($request->status !== RequestStatus::Approved) {
            throw ValidationException::withMessages(['status' => 'Sólo se puede implementar una solicitud aprobada.']);
        }

        return DB::transaction(function () use ($request, $actor) {
            $request->status = RequestStatus::Implemented;
            $request->implemented_at = now();
            $request->save();

            AuditLogger::logActor('requests.implemented', 'requests', $request, $actor);

            return $request;
        });
    }
}
