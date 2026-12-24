<?php

namespace App\Http\Requests;

use App\Enums\DetectionSource;
use App\Models\InventoryDetection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDetectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', InventoryDetection::class);
    }

    public function rules(): array
    {
        return [
            'source' => ['nullable', Rule::in(DetectionSource::values())],
            'detected_at' => ['nullable', 'date', 'before_or_equal:now'],
            // Una detección sin equipo debe traer al menos el identificador observado.
            'raw_identifier' => ['nullable', 'string', 'max:150', 'required_without:equipment_id'],
            'equipment_id' => ['nullable', 'integer', 'exists:equipment,id'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
