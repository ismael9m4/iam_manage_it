<?php

namespace App\Http\Requests;

use App\Enums\DependencyKind;
use App\Models\Dependency;
use App\Services\Inventory\InventoryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Alta de dependencia (D081). Acepta el código legible del elemento (EQ-…, SIT-…,
 * número de servicio, TKT-…) en `*_ref`, o el ID interno en `*_id` (API/tests).
 */
class StoreDependencyRequest extends FormRequest
{
    public const ALLOWED_TYPES = ['equipment', 'site', 'service', 'ticket'];

    /** @var array<string, int|null> */
    private array $resolved = [];

    public function authorize(): bool
    {
        return $this->user()->can('create', Dependency::class);
    }

    public function rules(): array
    {
        $rules = [
            'source_type' => ['required', Rule::in(self::ALLOWED_TYPES)],
            'target_type' => ['required', Rule::in(self::ALLOWED_TYPES)],
            'kind' => ['nullable', Rule::in(DependencyKind::values())],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        foreach (['source', 'target'] as $side) {
            $table = $this->tableFor((string) $this->input("{$side}_type"));
            $rules["{$side}_ref"] = ['nullable', 'string', 'max:64', "required_without:{$side}_id"];
            $rules["{$side}_id"] = array_merge(
                ['nullable', 'integer', 'min:1', "required_without:{$side}_ref"],
                $table ? [Rule::exists($table, 'id')] : []
            );
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'source_ref' => 'origen', 'source_id' => 'origen',
            'target_ref' => 'destino', 'target_id' => 'destino',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $inventory = app(InventoryService::class);
            foreach (['source' => 'origen', 'target' => 'destino'] as $side => $label) {
                $id = $this->filled("{$side}_id")
                    ? (int) $this->input("{$side}_id")
                    : $inventory->resolveReference((string) $this->input("{$side}_type"), (string) $this->input("{$side}_ref"));

                if ($id === null) {
                    $validator->errors()->add("{$side}_ref", "No se encontró el {$label} indicado.");
                }
                $this->resolved[$side] = $id;
            }
        });
    }

    /** @return array<string, mixed> datos normalizados con IDs internos resueltos */
    public function payload(): array
    {
        $data = $this->validated();

        return [
            'source_type' => $data['source_type'],
            'source_id' => $this->resolved['source'],
            'target_type' => $data['target_type'],
            'target_id' => $this->resolved['target'],
            'kind' => $data['kind'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /** Tabla comprobada en exists para cada tipo permitido; null si el tipo es inválido. */
    private function tableFor(string $type): ?string
    {
        return match ($type) {
            'equipment' => 'equipment',
            'site' => 'sites',
            'service' => 'services',
            'ticket' => 'tickets',
            default => null,
        };
    }
}
