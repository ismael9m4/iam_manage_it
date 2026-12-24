<?php

namespace App\Http\Requests;

use App\Enums\LaboratoryEntryStatus;
use Illuminate\Foundation\Http\FormRequest;

class CloseLaboratoryEgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $entry = $this->route('entry');

        if ($entry->status !== LaboratoryEntryStatus::InProgress && $entry->status !== LaboratoryEntryStatus::ReadyForPickup) {
            return false;
        }

        // El egreso exige laboratory.close_egress (STATE-MACHINES.md).
        return $this->user()->hasPermissionTo(LaboratoryEntryStatus::actionFor($entry->status, LaboratoryEntryStatus::Closed));
    }

    public function rules(): array
    {
        return [
            'exit_datetime' => ['nullable', 'date'],
            'exit_technician' => ['required', 'integer', 'exists:specialists,id'],
            'diagnosis' => ['nullable', 'string'],
            'work_performed' => ['nullable', 'string'],
            'final_condition' => ['nullable', 'string', 'max:255'],
            'exit_notes' => ['nullable', 'string'],
            'equipment_conditions' => ['nullable', 'array'],
            'equipment_conditions.*' => ['nullable', 'string'],
            'returned_items' => ['nullable', 'array'],
            'returned_items.*' => ['integer'],
        ];
    }
}
