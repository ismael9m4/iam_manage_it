<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReassignServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assign', $this->route('service'));
    }

    public function rules(): array
    {
        return [
            'specialist_id' => ['required', 'integer', 'exists:specialists,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
