<?php

namespace App\Http\Resources\Api;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Plan */
class PlanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Plan $plan */
        $plan = $this->resource;

        return [
            'ulid' => $plan->ulid,
            'name' => $plan->name,
            'description' => $plan->description,
            'monthly_price' => (float) $plan->monthly_price,
            'active' => $plan->active,
        ];
    }
}
