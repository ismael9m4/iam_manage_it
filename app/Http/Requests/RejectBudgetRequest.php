<?php

namespace App\Http\Requests;

use App\Models\Budget;
use Illuminate\Foundation\Http\FormRequest;

class RejectBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reject', $this->route('budget'));
    }

    public function rules(): array
    {
        return [
            // Motivo opcional (STATE-MACHINES.md Budget no lo exige para budgets).
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
