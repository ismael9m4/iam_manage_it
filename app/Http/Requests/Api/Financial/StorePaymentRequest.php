<?php

namespace App\Http\Requests\Api\Financial;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_ulid' => ['required', 'string', 'ulid'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'concept' => ['required', 'string', 'max:500'],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.charge_ulid' => ['required_with:allocations', 'string', 'ulid'],
            'allocations.*.amount' => ['required_with:allocations', 'numeric', 'gt:0', 'max:999999999.99'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ];
    }
}
