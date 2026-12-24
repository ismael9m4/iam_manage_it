<?php

namespace App\Http\Requests;

use App\Enums\ServiceType;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Ticket -> orden de mantenimiento (D082/D096). Requiere poder actualizar el
 * ticket Y crear servicios: la lógica de servicios sigue en ServiceService.
 */
class ConvertTicketToServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');

        return $ticket !== null
            && $this->user()->can('update', $ticket)
            && $this->user()->can('create', Service::class);
    }

    public function rules(): array
    {
        return [
            // "Mantenimiento" = preventivo o correctivo del catálogo existente de servicios.
            'service_type' => ['required', Rule::in([ServiceType::Corrective->value, ServiceType::Preventive->value])],
        ];
    }
}
