<?php

namespace App\Http\Resources\Api;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Service */
class ServiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Service $service */
        $service = $this->resource;

        return [
            'ulid' => $service->ulid,
            'number' => $service->number,
            'service_type' => $service->service_type?->value,
            'priority' => $service->priority?->value,
            'priority_label' => $service->priority?->label(),
            'status' => $service->status?->value,
            'status_label' => $service->status?->label(),
            'client' => [
                'ulid' => $service->client?->ulid,
                'display_name' => $service->client?->displayName(),
            ],
            'affiliation_ulid' => $service->affiliation?->ulid,
            'equipment' => $service->equipment->map(fn ($equipment) => [
                'ulid' => $equipment->ulid,
                'internal_code' => $equipment->internal_code,
            ])->values(),
            'specialist' => $this->when(
                ! $service->relationLoaded('currentAssignment') || $service->currentAssignment,
                fn () => [
                    'ulid' => $service->currentAssignment?->specialist?->ulid,
                    'display_name' => $service->currentAssignment?->specialist?->displayName(),
                ],
            ),
            'requested_at' => $service->requested_at?->toISOString(),
            'scheduled_date' => $service->scheduled_date?->toDateString(),
            'scheduled_time' => $service->scheduled_time?->format('H:i'),
            'problem_description' => $service->problem_description,
            'diagnosis' => $service->diagnosis,
            'work_performed' => $service->work_performed,
            'time_spent_minutes' => $service->time_spent_minutes,
            'finished_at' => $service->finished_at?->toISOString(),
            'final_condition' => $service->final_condition,
            'observations' => $service->observations,
            'created_at' => $service->created_at?->toISOString(),
        ];
    }
}
