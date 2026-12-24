<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLaboratoryEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('entry'));
    }

    public function rules(): array
    {
        return [
            'client_id' => ['sometimes', 'integer', 'exists:clients,id'],
            'problem_report' => ['nullable', 'string'],
            'intake_notes' => ['nullable', 'string'],
            'entry_datetime' => ['nullable', 'date'],
            'equipment' => ['nullable', 'array', 'min:1'],
            'equipment.*.equipment_id' => ['required', 'integer', 'distinct', 'exists:equipment,id'],
            'equipment.*.condition_in' => ['required', 'string'],
            'equipment.*.observations' => ['nullable', 'string'],
            'equipment.*.items' => ['nullable', 'array'],
            'equipment.*.items.*.name' => ['required_with:equipment.*.items', 'string', 'max:255'],
            'equipment.*.items.*.quantity' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
