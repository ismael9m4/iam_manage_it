<?php

namespace App\Http\Requests;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeEquipmentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $equipment = $this->route('equipment');
        $to = EquipmentStatus::tryFrom((string) $this->input('status'));
        $from = $equipment->status ?? EquipmentStatus::Active;

        // Entrar a un estado terminal (retired|sold|lost) o REVERTIR desde uno → equipment.retire.
        // Resto de transiciones operativas → equipment.update (STATE-MACHINES.md).
        if (($to && $to->isTerminal()) || $from->isTerminal()) {
            return $user->can('retire', $equipment) && $user->can('update', $equipment);
        }

        return $user->can('update', $equipment);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(EquipmentStatus::values())],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
