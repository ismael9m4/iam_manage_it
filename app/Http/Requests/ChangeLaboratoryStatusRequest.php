<?php

namespace App\Http\Requests;

use App\Enums\LaboratoryEntryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeLaboratoryStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El middleware del route ya exige laboratory.update; aquí se exige además el
        // permiso exacto de la transición (update/close_egress/cancel) según STATE-MACHINES.
        $entry = $this->route('entry');
        $to = LaboratoryEntryStatus::tryFrom((string) $this->input('status'));

        if ($to === null) {
            return false;
        }

        $needed = LaboratoryEntryStatus::actionFor($entry->status, $to);

        return $this->user()->hasPermissionTo($needed);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(LaboratoryEntryStatus::values())],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
