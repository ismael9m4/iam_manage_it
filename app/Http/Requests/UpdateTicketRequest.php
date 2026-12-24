<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): Response
    {
        // Response (no bool) para conservar el 404 anti-IDOR de TicketPolicy.
        return Gate::forUser($this->user())->inspect('update', $this->route('ticket'));
    }

    public function rules(): array
    {
        return [
            'subject' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['nullable', Rule::in(TicketPriority::values())],
            'due_at' => ['nullable', 'date'],
            'sla_due_at' => ['nullable', 'date'],
        ];
    }
}
