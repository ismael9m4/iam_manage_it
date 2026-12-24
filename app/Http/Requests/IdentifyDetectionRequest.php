<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IdentifyDetectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('detection'));
    }

    public function rules(): array
    {
        return [
            'equipment_id' => ['nullable', 'integer', 'required_without:equipment_code', 'exists:equipment,id'],
            'equipment_code' => ['nullable', 'string', 'max:64', 'required_without:equipment_id', 'exists:equipment,internal_code'],
        ];
    }
}
