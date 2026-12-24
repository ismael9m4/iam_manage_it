<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AssignTicketRequest extends FormRequest
{
    public function authorize(): Response
    {
        // Response (no bool) para conservar el 404 anti-IDOR de TicketPolicy.
        return Gate::forUser($this->user())->inspect('assign', $this->route('ticket'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
