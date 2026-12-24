<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateServiceRequest extends FormRequest
{
    /**
     * Único campo editable por un técnico propietario del servicio (auditoría #10).
     * Todo el resto de la edición es exclusiva de super_admin/admin/manager.
     */
    private const TECHNICIAN_ALLOWED_INPUT = ['observations', '_token', '_method'];

    public function authorize(): bool
    {
        // Policy: ownership D019 para técnico; sólo permiso para el resto.
        return $this->user()->can('update', $this->route('service'));
    }

    public function rules(): array
    {
        if ($this->isTechnicianEdit()) {
            return [
                'observations' => ['nullable', 'string'],
            ];
        }

        return [
            'service_type' => ['nullable', 'string'],
            'priority' => ['nullable', 'string'],
            'problem_description' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'work_performed' => ['nullable', 'string'],
            'time_spent_minutes' => ['nullable', 'integer', 'min:0'],
            'remote_tool' => ['nullable', 'string', 'max:255'],
            'remote_id' => ['nullable', 'string', 'max:255'],
            'remote_duration_minutes' => ['nullable', 'integer', 'min:0'],
            'visit_address' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string'],
            'equipment_ids' => ['nullable', 'array'],
            'equipment_ids.*' => ['integer', 'exists:equipment,id'],
        ];
    }

    /**
     * POST-F9 #7: coherencia de propietario en edición (el cliente del servicio no cambia).
     * Auditoría #10: para el técnico se RECHAZA cualquier campo distinto de
     * `observations` (no se confía en la UI: el backend filtra y valida estricto).
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->isTechnicianEdit()) {
                    foreach (array_diff(array_keys($this->all()), self::TECHNICIAN_ALLOWED_INPUT) as $field) {
                        $validator->errors()->add(
                            $field,
                            'Un técnico sólo puede editar las observaciones del servicio.'
                        );
                    }

                    return;
                }

                if (! is_array($this->input('equipment_ids'))) {
                    return;
                }

                $clientId = (int) $this->route('service')->client_id;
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
                            "El equipo {$item->internal_code} no pertenece al cliente del servicio."
                        );
                    }
                }
            },
        ];
    }

    /**
     * El técnico ya superó authorize() (ownership D019 vía ServicePolicy::update),
     * así que aquí su edición queda limitada a `observations`.
     */
    private function isTechnicianEdit(): bool
    {
        return $this->user()?->isTechnician() ?? false;
    }
}
