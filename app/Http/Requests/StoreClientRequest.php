<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\Services\DocumentNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Client::class);
    }

    protected function prepareForValidation(): void
    {
        // D03/D04 (F9-C): normalizar a dígitos antes de validar (preferencia del usuario).
        $this->merge([
            'dni' => $this->has('dni') ? DocumentNormalizer::normalizeDni($this->input('dni')) : null,
            'cuit' => $this->has('cuit') ? DocumentNormalizer::normalizeCuit($this->input('cuit')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['person', 'company'])],
            'first_name' => ['required_if:type,person', 'nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'company_name' => ['required_if:type,company', 'nullable', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            // D03: solo 7 u 8 dígitos. D04: 11 dígitos + estructura (prefijo CUIT).
            'dni' => ['nullable', 'string', 'regex:/^\d{7,8}$/'],
            'cuit' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if (! DocumentNormalizer::isValidCuit($value)) {
                    $fail('El CUIT no es válido (11 dígitos, prefijo 20/23/24/27/30/33/34).');
                }
            }],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'mobile' => ['nullable', 'string', 'max:50'],
            'address_street' => ['nullable', 'string', 'max:255'],
            'address_city' => ['nullable', 'string', 'max:255'],
            'address_province' => ['nullable', 'string', 'max:255'],
            'address_postal_code' => ['nullable', 'string', 'max:20'],
            'address_country' => ['nullable', 'string', 'size:2', 'exists:countries,code'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'suspended'])],
            'notes' => ['nullable', 'string'],
            'contacts' => ['nullable', 'array'],
            'contacts.*.name' => ['nullable', 'string', 'max:255'],
            'contacts.*.role' => ['nullable', 'string', 'max:255'],
            'contacts.*.email' => ['nullable', 'email'],
            'contacts.*.phone' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        // D07 (F9-C): presencia mínima según el tipo de titular.
        $validator->after(function ($validator) {
            $type = $this->input('type');

            if ($type === 'company' && blank($this->input('cuit'))) {
                $validator->errors()->add('cuit', 'El CUIT es obligatorio para clientes empresa.');
            }

            if ($type === 'person' && blank($this->input('dni')) && blank($this->input('cuit'))) {
                $validator->errors()->add('dni', 'El cliente persona debe tener al menos DNI o CUIT.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'first_name.required_if' => 'El nombre es obligatorio para clientes persona.',
            'company_name.required_if' => 'La razón social es obligatoria para clientes empresa.',
        ];
    }
}
