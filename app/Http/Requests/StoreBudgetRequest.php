<?php

namespace App\Http\Requests;

use App\Enums\BudgetItemKind;
use App\Models\Budget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Budget::class);
    }

    public function rules(): array
    {
        return [
            // Destinatario GENÉRICO (D066): cliente registrado opcional + texto libre
            // alternativo (no se obliga a crear un cliente para presupuestar).
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'equipment_id' => ['nullable', 'integer', 'exists:equipment,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            // "Ingreso de laboratorio" eliminado del formulario de presupuesto (#2.4):
            // budgets.laboratory_entry_id se conserva por compatibilidad histórica.
            'issue_date' => ['nullable', 'date'],
            // Vencimiento: reutiliza budgets.valid_until (columna existente desde
            // 2026_08_29_000009). No puede ser anterior a la fecha del presupuesto.
            'valid_until' => ['nullable', 'date', 'after_or_equal:issue_date'],
            // Condiciones de pago: texto libre (columna nueva 2026_10_01_000001).
            'payment_terms' => ['nullable', 'string', 'max:500'],
            'currency' => ['nullable', 'string', 'max:3'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kind' => ['required', Rule::in(BudgetItemKind::values())],
            'items.*.spare_part_id' => [
                'required_if:items.*.kind,spare_part',
                'prohibited_unless:items.*.kind,spare_part',
                'integer',
                'exists:spare_parts,id',
            ],
            'items.*.equipment_id' => ['nullable', 'integer', 'exists:equipment,id'],
            'items.*.description' => ['nullable', 'required_unless:items.*.kind,spare_part', 'string', 'max:500'],
            'items.*.currency' => ['nullable', 'string', 'max:3'],
            'items.*.scheduled_date' => ['nullable', 'date'],
            'items.*.duration_minutes' => ['nullable', 'integer', 'min:0'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * Destinatario: exactamente una de las dos modalidades (cliente registrado o texto libre).
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateRecipient($validator);
            },
        ];
    }

    /**
     * Regla compartida por alta y edición (D066): el destinatario debe ser UNO de los dos.
     *
     * Si la petición NO trae ninguna de las dos claves se considera una actualización
     * parcial: BudgetService conserva el destinatario ya capturado y no se valida.
     */
    protected function validateRecipient(Validator $validator): void
    {
        if (! $this->has('client_id') && ! $this->has('client_name')) {
            return;
        }

        $hasClient = $this->filled('client_id');
        $hasName = trim((string) $this->input('client_name')) !== '';

        if ($hasClient && $hasName) {
            $validator->errors()->add(
                'client_name',
                'No puede elegir un cliente registrado y escribir texto libre a la vez.',
            );

            return;
        }

        if (! $hasClient && ! $hasName) {
            $validator->errors()->add(
                'client_id',
                'Busque y seleccione un cliente o escriba el destinatario en texto libre.',
            );
        }
    }
}
