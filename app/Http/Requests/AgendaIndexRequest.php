<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Filtro de la Agenda por rango de fechas (Desde/Hasta). La fecha utilizada es la
 * de agendamiento real del turno (appointments.starts_at). Ambos extremos son
 * opcionales; si se envían ambos, Desde no puede ser posterior a Hasta.
 */
class AgendaIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Appointment::class);
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $from = $this->input('from');
                $to = $this->input('to');

                if ($from && $to && strtotime((string) $from) > strtotime((string) $to)) {
                    $validator->errors()->add('to', 'La fecha «Hasta» debe ser posterior o igual a «Desde».');
                }
            },
        ];
    }
}
