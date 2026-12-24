<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreTicketCommentRequest extends FormRequest
{
    public function authorize(): Response
    {
        // Response (no bool) para conservar el 404 anti-IDOR de TicketPolicy.
        return Gate::forUser($this->user())->inspect('comment', $this->route('ticket'));
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
        ];
    }
}
