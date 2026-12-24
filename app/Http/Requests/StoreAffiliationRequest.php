<?php

namespace App\Http\Requests;

use App\Models\Affiliation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAffiliationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Affiliation::class);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'billing_frequency' => ['required', Rule::in(['monthly', 'quarterly', 'semiannual', 'annual'])],
            'charging_mode' => ['required', Rule::in(['advance', 'due'])],
            'billing_day' => ['required', 'integer', 'between:1,31'],
            'early_payment_discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'late_surcharge_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            // D02/D05 (F9-C): el N.º de afiliación se deriva del documento del cliente.
            // No puede cargarse como texto libre.
            'affiliation_number' => ['prohibited'],
            'document_type' => ['nullable', Rule::in(['dni', 'cuit'])],
            'notes' => ['nullable', 'string'],
        ];
    }
}
