<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CloseCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('close', $this->route('case'));
    }

    public function rules(): array
    {
        return ['resolution_summary' => ['required', 'string', 'min:5', 'max:5000']];
    }
}
