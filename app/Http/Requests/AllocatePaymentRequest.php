<?php

namespace App\Http\Requests;

use App\Models\FinancialMovement;
use Illuminate\Foundation\Http\FormRequest;

class AllocatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('allocatePayment', FinancialMovement::class);
    }

    public function rules(): array
    {
        return [
            'charge_movement_id' => ['required', 'integer', 'exists:financial_movements,id'],
            'source_movement_id' => ['required', 'integer', 'exists:financial_movements,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
