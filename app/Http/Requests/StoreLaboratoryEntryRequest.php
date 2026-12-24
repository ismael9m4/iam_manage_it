<?php

namespace App\Http\Requests;

use App\Models\LaboratoryEntry;
use Illuminate\Foundation\Http\FormRequest;

class StoreLaboratoryEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LaboratoryEntry::class);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'problem_report' => ['nullable', 'string'],
            'intake_notes' => ['nullable', 'string'],
            'entry_datetime' => ['nullable', 'date'],
            'equipment' => ['required', 'array', 'min:1'],
            'equipment.*.equipment_id' => ['required', 'integer', 'distinct', 'exists:equipment,id'],
            'equipment.*.condition_in' => ['required', 'string'],
            'equipment.*.observations' => ['nullable', 'string'],
            'equipment.*.items' => ['nullable', 'array'],
            'equipment.*.items.*.name' => ['required_with:equipment.*.items', 'string', 'max:255'],
            'equipment.*.items.*.quantity' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
