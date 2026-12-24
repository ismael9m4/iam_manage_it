<?php

namespace App\Http\Requests;

use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;

class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Plan::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:plans,name'],
            'description' => ['nullable', 'string'],
            'monthly_price' => ['required', 'numeric', 'min:0.01'],
            'active' => ['sometimes', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.equipment_type_id' => ['required', 'integer', 'distinct', 'exists:equipment_types,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }
}
