<?php

namespace App\Http\Requests;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DecideRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ServiceRequest $request */
        $request = $this->route('service_request');
        $ability = $this->input('status') === RequestStatus::Rejected->value ? 'reject' : 'approve';

        return $this->user()->can($ability, $request);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([RequestStatus::Approved->value, RequestStatus::Rejected->value])],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('status') === RequestStatus::Rejected->value && trim((string) $this->input('reason')) === '') {
                $validator->errors()->add('reason', 'El motivo es obligatorio al rechazar una solicitud.');
            }
        }];
    }
}
