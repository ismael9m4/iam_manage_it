<?php

namespace App\Http\Requests;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ChangeTicketStatusRequest extends FormRequest
{
    public function authorize(): Response|bool
    {
        /** @var Ticket $ticket */
        $ticket = $this->route('ticket');

        // Alcance primero: un ticket ajeno responde 404 (anti-IDOR, D095).
        $visible = Gate::forUser($this->user())->inspect('view', $ticket);
        if ($visible->denied()) {
            return $visible;
        }

        $status = TicketStatus::tryFrom((string) $this->input('status'));

        // Estado desconocido: se deja pasar a rules() para responder 422, no 403.
        return $status === null
            || $this->user()->hasPermissionTo(TicketStatus::actionFor($ticket->status, $status));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(TicketStatus::values())],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Ticket $ticket */
            $ticket = $this->route('ticket');
            $to = TicketStatus::tryFrom((string) $this->input('status'));

            if ($to && ! $ticket->status->canTransitionTo($to)) {
                $validator->errors()->add('status', 'Transición de estado no permitida.');
            }
        }];
    }
}
