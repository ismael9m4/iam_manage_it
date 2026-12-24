<?php

namespace App\Http\Resources\Api;

use App\Models\Budget;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Budget */
class BudgetResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Budget $budget */
        $budget = $this->resource;

        return [
            'ulid' => $budget->ulid,
            'number' => $budget->number,
            'client' => [
                'ulid' => $budget->client?->ulid,
                'display_name' => $budget->client?->displayName(),
            ],
            'equipment_ulid' => $budget->equipment?->ulid,
            'service_ulid' => $budget->service?->ulid,
            'laboratory_entry_ulid' => $budget->laboratoryEntry?->ulid,
            'issue_date' => $budget->issue_date?->toDateString(),
            'valid_until' => $budget->valid_until?->toDateString(),
            'status' => $budget->status?->value,
            'status_label' => $budget->status?->label(),
            'currency' => $budget->currency,
            'subtotal' => (float) $budget->subtotal,
            'discount_total' => (float) $budget->discount_total,
            'tax_rate' => (float) $budget->tax_rate,
            'tax_amount' => (float) $budget->tax_amount,
            'total' => (float) $budget->total,
            'notes' => $budget->notes,
            'items' => $budget->items->map(fn ($item) => [
                'kind' => $item->kind,
                'description' => $item->description,
                'equipment_ulid' => $item->equipment?->ulid,
                'currency' => $item->currency,
                'scheduled_date' => $item->scheduled_date?->toDateString(),
                'duration_minutes' => $item->duration_minutes,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
            ])->values(),
            'created_at' => $budget->created_at?->toISOString(),
        ];
    }
}
