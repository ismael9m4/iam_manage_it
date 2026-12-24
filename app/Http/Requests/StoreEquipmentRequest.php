<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Equipment::class);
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
            'owner_client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'current_affiliation_id' => ['nullable', 'integer', 'exists:affiliations,id'],
            'location_description' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(EquipmentStatus::values())],
            'condition' => ['nullable', Rule::in(EquipmentCondition::values())],
            'notes' => ['nullable', 'string'],
            'attributes' => ['nullable', 'array'],
        ];
    }
}
