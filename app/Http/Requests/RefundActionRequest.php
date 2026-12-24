<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RefundActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La acción concreta (approve/reject/cancel/execute) se valida en el controlador.
        return true;
    }

    public function rules(): array
    {
        return [
            // Motivo opcional en la UI; el servicio lo registra con default auditable.
            'reason' => ['nullable', 'string', 'max:1000'],
            'action' => ['sometimes', 'string', 'in:reject,cancel'],
        ];
    }
}
