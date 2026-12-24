<?php

namespace App\Http\Requests;

use App\Enums\ChangeStatus;
use App\Models\ChangeRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DecideChangeRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ChangeRequest $change */
        $change = $this->route('change');
        $ability = $this->input('status') === ChangeStatus::Rejected->value ? 'reject' : 'approve';

        return $this->user()->can($ability, $change);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([ChangeStatus::Approved->value, ChangeStatus::Rejected->value])],
            // Igual que en solicitudes: el rechazo exige motivo auditable.
            'reason' => ['nullable', 'required_if:status,rejected', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('status') === ChangeStatus::Rejected->value && trim((string) $this->input('reason')) === '') {
                $validator->errors()->add('reason', 'El motivo es obligatorio al rechazar un cambio.');
            }
        }];
    }
}
