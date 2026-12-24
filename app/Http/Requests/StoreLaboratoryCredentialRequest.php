<?php

namespace App\Http\Requests;

use App\Models\LaboratoryCredential;
use Illuminate\Foundation\Http\FormRequest;

class StoreLaboratoryCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LaboratoryCredential::class);
    }

    public function rules(): array
    {
        return [
            'equipment_id' => ['required', 'integer', 'exists:equipment,id'],
            'label' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255'],
            'secret' => ['required', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
