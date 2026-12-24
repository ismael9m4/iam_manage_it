<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('send', $this->route('budget'));
    }

    public function rules(): array
    {
        return [];
    }
}
