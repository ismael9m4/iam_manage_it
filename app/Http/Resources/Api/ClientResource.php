<?php

namespace App\Http\Resources\Api;

use App\Models\Client;
use App\Services\DocumentNormalizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Client */
class ClientResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Client $client */
        $client = $this->resource;

        return [
            'ulid' => $client->ulid,
            'type' => $client->type?->value,
            'display_name' => $client->displayName(),
            'first_name' => $client->first_name,
            'last_name' => $client->last_name,
            'company_name' => $client->company_name,
            'trade_name' => $client->trade_name,
            // D09 (F9-C): documentos enmascarados (primeros 2 + último 1 dígito).
            'dni' => DocumentNormalizer::mask($client->dni),
            'cuit' => DocumentNormalizer::mask($client->cuit),
            'email' => $client->email,
            'phone' => $client->phone,
            'mobile' => $client->mobile,
            'address' => [
                'street' => $client->address_street,
                'city' => $client->address_city,
                'province' => $client->address_province,
                'postal_code' => $client->address_postal_code,
                'country' => $client->address_country,
            ],
            'status' => $client->status?->value,
            'status_label' => $client->status?->label(),
            'financial_status' => $client->financial_status?->value,
            'financial_status_label' => $client->financial_status?->label(),
            'saldo' => round((float) $client->financialMovements()->sum('amount'), 2),
            'created_at' => $client->created_at?->toISOString(),
        ];
    }
}
