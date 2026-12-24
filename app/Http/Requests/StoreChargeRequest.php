<?php

namespace App\Http\Requests;

use App\Models\FinancialMovement;
use Illuminate\Foundation\Http\FormRequest;

class StoreChargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createCharge', FinancialMovement::class);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'concept' => ['required', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'affiliation_id' => ['nullable', 'integer', 'exists:affiliations,id'],
            'period_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'period_month' => ['nullable', 'integer', 'between:1,12'],
            'subtype' => ['nullable', 'string', 'max:100'],
        ];
    }
}
