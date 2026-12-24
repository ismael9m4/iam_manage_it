<?php

namespace App\Http\Requests\Api\Financial;

use App\Enums\RefundReasonCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRefundRequest extends FormRequest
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
            'reason_category' => ['required', Rule::in(RefundReasonCategory::values())],
            'reason' => ['required', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ];
    }
}
