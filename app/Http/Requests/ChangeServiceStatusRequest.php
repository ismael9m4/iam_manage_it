<?php

namespace App\Http\Requests;

use App\Enums\ServiceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeServiceStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El middleware del route ya exige services.update; aquí se exige además
        // ownership D019 (auditoría #10, anti-IDOR): el técnico sólo cambia el
        // estado de servicios asignados a él. El resto sólo necesita permiso.
        $service = $this->route('service');

        if (! $this->user()->can('update', $service)) {
            return false;
        }

        // Permiso específico de la transición (assign/close/cancel) según
        // STATE-MACHINES.md.
        $to = ServiceStatus::from((string) $this->input('status'));
        $needed = ServiceStatus::actionFor($service->status, $to);

        return $this->user()->hasPermissionTo($needed);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(ServiceStatus::values())],
            'diagnosis' => ['nullable', 'string'],
            'work_performed' => ['nullable', 'string'],
            'time_spent_minutes' => ['nullable', 'integer', 'min:0'],
            'final_condition' => ['nullable', 'string', 'max:255'],
            'summary_for_history' => ['nullable', 'string'],
            'observations' => ['nullable', 'string'],
        ];
    }
}
