<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LinkCaseTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('case'));
    }

    public function rules(): array
    {
        return [
            'ticket_number' => ['required', 'string', 'regex:/^TKT-\d{6}$/i', 'exists:tickets,number'],
        ];
    }

    public function messages(): array
    {
        return ['ticket_number.exists' => 'No existe un ticket con ese número.'];
    }
}
