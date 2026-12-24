<?php

namespace App\Http\Resources\Api;

use App\Models\LaboratoryEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LaboratoryEntry */
class LaboratoryEntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var LaboratoryEntry $entry */
        $entry = $this->resource;

        return [
            'ulid' => $entry->ulid,
            'number' => $entry->number,
            'client' => [
                'ulid' => $entry->client?->ulid,
                'display_name' => $entry->client?->displayName(),
            ],
            'status' => $entry->status?->value,
            'status_label' => $entry->status?->label(),
            'equipment' => $entry->equipment->map(fn ($equipment) => [
                'ulid' => $equipment->ulid,
                'internal_code' => $equipment->internal_code,
            ])->values(),
            'problem_report' => $entry->problem_report,
            'intake_notes' => $entry->intake_notes,
            'entry_datetime' => $entry->entry_datetime?->toISOString(),
            'received_by' => $entry->received_by,
            'exit_datetime' => $entry->exit_datetime?->toISOString(),
            'exit_technician' => $entry->exit_technician,
            'diagnosis' => $entry->diagnosis,
            'work_performed' => $entry->work_performed,
            'final_condition' => $entry->final_condition,
            'exit_notes' => $entry->exit_notes,
            'created_at' => $entry->created_at?->toISOString(),
        ];
    }
}
