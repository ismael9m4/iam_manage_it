<?php

namespace App\Http\Requests;

use App\Enums\RefundReasonCategory;
use App\Models\Refund;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Refund::class);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason_category' => ['required', Rule::in(RefundReasonCategory::values())],
            'reason' => ['required', 'string', 'max:1000'],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
        ];
    }
}
