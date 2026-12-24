<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('equipment'));
    }

    public function rules(): array
    {
        return [
            'equipment_type_id' => ['required', 'integer', 'exists:equipment_types,id'],
            'category' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.(int) date('Y') + 1],
            'acquired_at' => ['nullable', 'date'],
            'current_affiliation_id' => ['nullable', 'integer', 'exists:affiliations,id'],
            'condition' => ['nullable', Rule::in(EquipmentCondition::values())],
            'notes' => ['nullable', 'string'],
            'attributes' => ['nullable', 'array'],
        ];
    }
}
