<?php

namespace App\Http\Requests;

use App\Enums\RequestType;
use App\Models\ServiceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ServiceRequest::class);
    }

    public function rules(): array
    {
        return [
            'ticket_id' => ['nullable', 'integer', 'exists:tickets,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'type' => ['required', Rule::in(RequestType::values())],
            'description' => ['required', 'string', 'max:5000'],
        ];
    }
}
