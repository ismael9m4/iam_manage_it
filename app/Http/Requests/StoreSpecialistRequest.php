<?php

namespace App\Http\Requests;

use App\Enums\SpecialistProfessionalType;
use App\Models\Specialist;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSpecialistRequest extends FormRequest
{
    /**
     * Normaliza el checkbox omitido del form: ausencia (unchecked) === false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'has_mobility' => $this->boolean('has_mobility'),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', Specialist::class);
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'dni' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'mobile' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'specialty' => ['nullable', 'string', 'max:255'],
            'professional_type' => ['nullable', Rule::in(SpecialistProfessionalType::values())],
            'has_mobility' => ['boolean'],
            'status' => ['nullable', 'string'],
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:specialists,user_id'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * POST-F9 #6: el técnico debe tener al menos un medio de contacto (phone O mobile).
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $phone = trim((string) $this->input('phone'));
                $mobile = trim((string) $this->input('mobile'));

                if ($phone === '' && $mobile === '') {
                    $validator->errors()->add('contact', 'El técnico debe tener al menos un teléfono o un móvil.');
                }
            },
        ];
    }
}
