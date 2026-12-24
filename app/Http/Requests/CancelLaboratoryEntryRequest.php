<?php

namespace App\Http\Requests;

use App\Enums\LaboratoryEntryStatus;
use Illuminate\Foundation\Http\FormRequest;

class CancelLaboratoryEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $entry = $this->route('entry');

        if ($entry->status->isTerminal()) {
            return false;
        }

        // Cancelación exige laboratory.cancel (STATE-MACHINES.md).
        return $this->user()->hasPermissionTo(LaboratoryEntryStatus::actionFor($entry->status, LaboratoryEntryStatus::Cancelled));
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
