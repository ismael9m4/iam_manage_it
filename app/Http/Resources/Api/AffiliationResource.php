<?php

namespace App\Http\Resources\Api;

use App\Models\Affiliation;
use App\Services\DocumentNormalizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Affiliation */
class AffiliationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Affiliation $affiliation */
        $affiliation = $this->resource;

        return [
            'ulid' => $affiliation->ulid,
            // D09 (F9-C): documento enmascarado + tipo (dni|cuit).
            'document_type' => $affiliation->document_type,
            'affiliation_number' => DocumentNormalizer::mask($affiliation->affiliation_number),
            'client' => [
                'ulid' => $affiliation->client?->ulid,
                'display_name' => $affiliation->client?->displayName(),
            ],
            'plan' => [
                'ulid' => $affiliation->plan?->ulid,
                'name' => $affiliation->plan?->name,
            ],
            'status' => $affiliation->status?->value,
            'status_label' => $affiliation->status?->label(),
            'start_date' => $affiliation->start_date?->toDateString(),
            'end_date' => $affiliation->end_date?->toDateString(),
            'monthly_amount' => (float) $affiliation->monthly_amount,
            'billing_frequency' => $affiliation->billing_frequency?->value,
            'charging_mode' => $affiliation->charging_mode?->value,
            'billing_day' => $affiliation->billing_day,
            'notes' => $affiliation->notes,
            'created_at' => $affiliation->created_at?->toISOString(),
        ];
    }
}
