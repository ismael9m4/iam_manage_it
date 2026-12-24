<?php

namespace App\Http\Requests;

use App\Enums\ServicePriority;
use App\Enums\ServiceType;
use App\Models\Equipment;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Service::class);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'affiliation_id' => ['nullable', 'integer', 'exists:affiliations,id'],
            'service_type' => ['nullable', Rule::in(ServiceType::values())],
            'priority' => ['nullable', Rule::in(ServicePriority::values())],
            'requested_at' => ['nullable', 'date'],
            'scheduled_date' => ['nullable', 'date'],
            'scheduled_time' => ['nullable', 'date_format:H:i'],
            'specialist_id' => ['nullable', 'integer', 'exists:specialists,id'],
            'problem_description' => ['nullable', 'string'],
            'observations' => ['nullable', 'string'],
            'visit_address' => ['nullable', 'string', 'max:255'],
            'equipment_ids' => ['nullable', 'array'],
            'equipment_ids.*' => ['integer', 'exists:equipment,id'],
        ];
    }

    /**
     * POST-F9 #7: los equipos afectados deben pertenecer al cliente del servicio
     * (owner_client_id null = equipo suelto, válido) o dar error por fila.
     *
     * Alta completa (#10): asignar un especialista exige programar antes (máquina de
     * estados), y sólo un usuario con permiso de asignación puede hacerlo.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateEquipmentOwnership($validator);
                $this->validateAssignment($validator);
            },
        ];
    }

    protected function validateAssignment(Validator $validator): void
    {
        $specialistId = $this->input('specialist_id');

        if (! $specialistId) {
            return;
        }

        if (! $this->input('scheduled_date')) {
            $validator->errors()->add(
                'specialist_id',
                'Debe programar el servicio (fecha) antes de asignar un especialista.',
            );
        }

        if (! $this->user()->hasPermissionTo('services.assign')) {
            $validator->errors()->add(
                'specialist_id',
                'No tiene permiso para asignar especialistas.',
            );
        }
    }

    protected function validateEquipmentOwnership(Validator $validator): void
    {
        if (! is_array($this->input('equipment_ids'))) {
            return;
        }

        $clientId = (int) $this->input('client_id');
        $ids = array_values(array_filter(array_map('intval', $this->input('equipment_ids'))));

        if ($ids === []) {
            return;
        }

        $equipment = Equipment::withTrashed()->whereIn('id', $ids)->get()->keyBy('id');

        foreach ($ids as $index => $id) {
            $item = $equipment->get($id);

            if (! $item) {
                $validator->errors()->add("equipment_ids.{$index}", 'El equipo seleccionado no existe.');

                continue;
            }

            if ($item->owner_client_id !== null && (int) $item->owner_client_id !== $clientId) {
                $validator->errors()->add(
                    "equipment_ids.{$index}",
                    "El equipo {$item->internal_code} no pertenece al cliente seleccionado."
                );
            }
        }
    }
}
