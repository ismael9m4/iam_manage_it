<?php

namespace App\Http\Requests;

use App\Enums\AffiliationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeAffiliationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('affiliation'));
    }

    public function rules(): array
    {
        return [
            'to_status' => ['required', Rule::in(AffiliationStatus::values())],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'to_status.required' => 'Seleccione un estado de destino.',
            'to_status.in' => 'El estado de destino no es válido.',
        ];
    }
}
