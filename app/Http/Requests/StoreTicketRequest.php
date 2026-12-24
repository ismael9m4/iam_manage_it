<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Models\Equipment;
use App\Models\Site;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'equipment_id' => ['nullable', 'integer', 'exists:equipment,id'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'case_id' => ['nullable', 'integer', 'exists:cases,id'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['nullable', Rule::in(TicketPriority::values())],
            'due_at' => ['nullable', 'date'],
            'sla_due_at' => ['nullable', 'date', 'after_or_equal:due_at'],
            'responsible_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $clientId = (int) $this->input('client_id');

            if ($this->input('equipment_id')) {
                $equipment = Equipment::find((int) $this->input('equipment_id'));
                if ($equipment && $equipment->owner_client_id !== null && (int) $equipment->owner_client_id !== $clientId) {
                    $validator->errors()->add('equipment_id', 'El equipo seleccionado no pertenece al cliente del ticket.');
                }
            }

            if ($this->input('site_id')) {
                $site = Site::find((int) $this->input('site_id'));
                if ($site && $site->client_id !== null && (int) $site->client_id !== $clientId) {
                    $validator->errors()->add('site_id', 'La sede seleccionada no pertenece al cliente del ticket.');
                }
            }
        }];
    }
}
