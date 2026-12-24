<?php

namespace App\Services;

use App\Enums\LabelKind;
use App\Models\LabelTemplate;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * CRUD de plantillas de etiquetas (#53) con auditoría D016.
 * qr_labels.template.created / qr_labels.template.updated.
 */
class LabelTemplateService
{
    public function store(array $data, ?User $user, ?Request $request = null): LabelTemplate
    {
        $template = LabelTemplate::create($data);

        AuditLogger::log(
            'qr_labels.template.created',
            'qr_labels',
            $template,
            valuesAfter: $template->getAttributes(),
            request: $request,
        );

        return $template;
    }

    public function update(LabelTemplate $template, array $data, ?User $user, ?Request $request = null): LabelTemplate
    {
        $old = $template->getAttributes();
        $template->update($data);

        AuditLogger::log(
            'qr_labels.template.updated',
            'qr_labels',
            $template,
            valuesBefore: $old,
            valuesAfter: $template->getAttributes(),
            request: $request,
        );

        return $template;
    }

    /**
     * Validación de campos según kind. layout_config es JSON libre (DATABASE.md §275).
     */
    public static function rules(string $kind): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:200'],
            'kind' => ['required', 'in:'.implode(',', LabelKind::values())],
            'layout_config' => ['nullable', 'array'],
            'active' => ['sometimes', 'boolean'],
        ];

        if (in_array($kind, ['warranty', 'maintenance_review'], true)) {
            $rules['layout_config.legal_text'] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }
}
