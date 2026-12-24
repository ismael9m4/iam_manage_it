<?php

namespace App\Http\Requests;

use App\Models\FinancialMovement;
use Illuminate\Foundation\Http\FormRequest;

class StoreCreditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createCredit', FinancialMovement::class);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'concept' => ['required', 'string', 'max:255'],
            'subtype' => ['required', 'string', 'in:bonification,discount'],
        ];
    }
}
