<?php

namespace App\Http\Requests;

use App\Models\Setting;
use App\Services\SettingsCatalog;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida SOLO las keys de la whitelist de SettingsCatalog (D040).
 * No expone .env ni permite crear keys arbitrarias.
 */
class UpdateSettingsRequest extends FormRequest
{
    public function __construct(private readonly SettingsCatalog $catalog)
    {
        parent::__construct();
    }

    /**
     * Normaliza checkboxes omitidos (ausencia === false) para las keys booleanas.
     *
     * Nota: NO se usa `merge()` porque Laravel interpreta el `.` de las claves
     * como anidación (data_set); la clave literal se fija directo en el input source.
     */
    protected function prepareForValidation(): void
    {
        foreach ($this->catalog->keys() as $key) {
            if (($this->catalog->definition($key)['type'] ?? null) === 'bool') {
                // `boolean()` usa data_get (anidación); leemos la clave literal del source.
                $value = $this->getInputSource()->get($key);
                $this->getInputSource()->set($key, filter_var($value ?? false, FILTER_VALIDATE_BOOLEAN));
            }
        }
    }

    public function authorize(): bool
    {
        return $this->user()->can('update', Setting::class);
    }

    public function rules(): array
    {
        $rules = [];

        foreach ($this->catalog->keys() as $key) {
            // Laravel interpreta `.` como notación anidada; se escapa para validar
            // la clave literal (p. ej. `app.name` es una clave plana de settings).
            $rules[$this->escapeKey($key)] = $this->catalog->definition($key)['rules'];
        }

        return $rules;
    }

    public function validKeys(): array
    {
        return $this->catalog->keys();
    }

    protected function escapeKey(string $key): string
    {
        return str_replace('.', '\\.', $key);
    }
}
