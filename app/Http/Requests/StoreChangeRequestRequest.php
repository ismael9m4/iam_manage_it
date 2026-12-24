<?php

namespace App\Http\Requests;

use App\Enums\ChangeRisk;
use App\Models\ChangeRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChangeRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ChangeRequest::class);
    }

    public function rules(): array
    {
        return [
            'ticket_id' => ['nullable', 'integer', 'exists:tickets,id'],
            'request_id' => ['nullable', 'integer', 'exists:service_requests,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'equipment_id' => ['nullable', 'integer', 'exists:equipment,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'risk' => ['nullable', Rule::in(ChangeRisk::values())],
        ];
    }
}
