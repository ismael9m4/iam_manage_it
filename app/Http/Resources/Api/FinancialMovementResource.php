<?php

namespace App\Http\Resources\Api;

use App\Models\FinancialMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FinancialMovement */
class FinancialMovementResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var FinancialMovement $movement */
        $movement = $this->resource;

        return [
            'ulid' => $movement->ulid,
            'type' => $movement->type?->value,
            'type_label' => $movement->type?->label(),
            'subtype' => $movement->subtype,
            'amount' => (float) $movement->amount,
            'currency' => $movement->currency,
            'occurred_at' => $movement->occurred_at?->toISOString(),
            'due_date' => $movement->due_date?->toDateString(),
            'concept' => $movement->concept,
            'reference' => $movement->reference,
            'charge_status' => $movement->charge_status?->value,
            'charge_status_label' => $movement->charge_status?->label(),
            'affiliation_ulid' => $movement->affiliation?->ulid,
            'period' => $movement->period_year && $movement->period_month
                ? ['year' => $movement->period_year, 'month' => $movement->period_month]
                : null,
            'payment_method' => [
                'ulid' => $movement->paymentMethod?->ulid,
                'name' => $movement->paymentMethod?->name,
            ],
            'client' => [
                'ulid' => $movement->client?->ulid,
                'display_name' => $movement->client?->displayName(),
            ],
            'created_at' => $movement->created_at?->toISOString(),
        ];
    }
}
