<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignResponsibleRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La responsabilidad es un dato de inventario, no una edición del equipo.
        return $this->user()->can('inventory.update');
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
            // Opcional (D100): vincula el cambio de responsable a un CHG aprobado.
            'change_number' => ['nullable', 'string', 'max:20', Rule::exists('change_requests', 'number')->whereIn('status', ['approved', 'implemented'])],
        ];
    }
}
