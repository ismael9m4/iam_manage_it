<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambio de sede de un activo (D100): siempre auditado y, opcionalmente, ligado a
 * un cambio aprobado/implementado (CHG-…).
 */
class AssignEquipmentSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('inventory.update');
    }

    public function rules(): array
    {
        return [
            'site_id' => ['nullable', 'integer', Rule::exists('sites', 'id')->where('active', true)],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'change_number' => ['nullable', 'string', 'max:20', Rule::exists('change_requests', 'number')->whereIn('status', ['approved', 'implemented'])],
        ];
    }

    public function messages(): array
    {
        return [
            'change_number.exists' => 'El cambio indicado no existe o no está aprobado.',
            'site_id.exists' => 'La sede no existe o está inactiva.',
        ];
    }
}
