<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('plan'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('plans', 'name')->ignore($this->route('plan'))],
            'description' => ['nullable', 'string'],
            'monthly_price' => ['required', 'numeric', 'min:0.01'],
            'active' => ['sometimes', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.equipment_type_id' => ['required', 'integer', 'distinct', 'exists:equipment_types,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }
}
