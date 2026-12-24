<?php

namespace App\Http\Resources\Api;

use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Equipment */
class EquipmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Equipment $equipment */
        $equipment = $this->resource;

        return [
            'ulid' => $equipment->ulid,
            'internal_code' => $equipment->internal_code,
            'equipment_type' => [
                'ulid' => $equipment->equipmentType?->ulid,
                'name' => $equipment->equipmentType?->name,
            ],
            'parent_id' => $equipment->parent_id,
            'parent' => $equipment->parent ? [
                'ulid' => $equipment->parent->ulid,
                'internal_code' => $equipment->parent->internal_code,
            ] : null,
            'category' => $equipment->category,
            'brand' => $equipment->brand,
            'model' => $equipment->model,
            'serial_number' => $equipment->serial_number,
            'year' => $equipment->year,
            'acquired_at' => $equipment->acquired_at?->toDateString(),
            'owner_client' => [
                'ulid' => $equipment->ownerClient?->ulid,
                'display_name' => $equipment->ownerClient?->displayName(),
            ],
            'location_description' => $equipment->location_description,
            'status' => $equipment->status?->value,
            'status_label' => $equipment->status?->label(),
            'condition' => $equipment->condition?->value,
            'condition_label' => $equipment->condition?->label(),
            'notes' => $equipment->notes,
        ];
    }
}
