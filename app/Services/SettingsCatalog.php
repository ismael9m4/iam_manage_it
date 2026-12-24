<?php

namespace App\Services;

/**
 * Catálogo de settings editables en la UI (Fase 9-A, D040).
 *
 * Whitelist estricta: solo se exponen keys respaldadas por SettingSeeder/código.
 * NO se edita .env y NO se inventan settings. Los valores de tipo `array`
 * se editan como texto separado por comas (textarea) y se persisten como array JSON.
 */
class SettingsCatalog
{
    public function definitions(): array
    {
        return [
            // Grupo general
            'app.name' => [
                'group' => 'general', 'type' => 'string',
                'label' => 'Nombre de la aplicación',
                'default' => 'IAM Manage IT',
                'rules' => ['required', 'string', 'max:255'],
            ],
            'app.timezone' => [
                'group' => 'general', 'type' => 'string',
                'label' => 'Zona horaria',
                'default' => 'America/Argentina/Buenos_Aires',
                'rules' => ['required', 'string', 'max:64'],
            ],
            'app.date_format' => [
                'group' => 'general', 'type' => 'string',
                'label' => 'Formato de fecha',
                'default' => 'd/m/Y',
                'rules' => ['required', 'string', 'max:32'],
            ],
            // Grupo financial
            'app.currency' => [
                'group' => 'financial', 'type' => 'string',
                'label' => 'Moneda (ISO 4217)',
                'default' => 'ARS',
                'rules' => ['required', 'string', 'max:3'],
            ],
            'financial.tax_rate' => [
                'group' => 'financial', 'type' => 'numeric',
                'label' => 'Tasa de IVA (%)',
                'default' => '21',
                'rules' => ['required', 'numeric', 'min:0', 'max:100'],
            ],
            'financial.invoice_prefix' => [
                'group' => 'financial', 'type' => 'string',
                'label' => 'Prefijo de factura',
                'default' => 'FC-',
                'rules' => ['required', 'string', 'max:16'],
            ],
            'financial.grace_days' => [
                'group' => 'financial', 'type' => 'int',
                'label' => 'Días de gracia',
                'default' => 5,
                'rules' => ['required', 'integer', 'min:0'],
            ],
            'financial.delinquent_min_debt' => [
                'group' => 'financial', 'type' => 'numeric',
                'label' => 'Deuda mínima para mora',
                'default' => 100,
                'rules' => ['required', 'numeric', 'min:0'],
            ],
            // Grupo qr_labels
            'qr.url_template' => [
                'group' => 'qr_labels', 'type' => 'string',
                'label' => 'Plantilla de URL pública del QR',
                'default' => '',
                'rules' => ['nullable', 'string', 'max:255'],
            ],
            'qr.public_fields' => [
                'group' => 'qr_labels', 'type' => 'array',
                'label' => 'Campos públicos del QR (separados por coma)',
                'default' => ['internal_code', 'equipment_type', 'brand', 'model', 'organization', 'contact_message'],
                'rules' => ['nullable', 'string', 'max:1000'],
            ],
            'labels.default_text' => [
                'group' => 'qr_labels', 'type' => 'string',
                'label' => 'Texto por defecto de las etiquetas',
                'default' => 'Equipo registrado — IAM Manage IT',
                'rules' => ['nullable', 'string', 'max:500'],
            ],
            'files.allowed_mimes' => [
                'group' => 'qr_labels', 'type' => 'array',
                'label' => 'Extensiones permitidas (separadas por coma)',
                'default' => ['jpg', 'png', 'pdf'],
                'rules' => ['nullable', 'string', 'max:255'],
            ],
            'files.max_size_kb' => [
                'group' => 'qr_labels', 'type' => 'int',
                'label' => 'Tamaño máximo de archivos (KB)',
                'default' => 8192,
                'rules' => ['required', 'integer', 'min:1'],
            ],
            // Grupo notifications
            'notifications.email_enabled' => [
                'group' => 'notifications', 'type' => 'bool',
                'label' => 'Habilitar notificaciones por email',
                'default' => false,
                'rules' => ['nullable', 'boolean'],
            ],
        ];
    }

    public function keys(): array
    {
        return array_keys($this->definitions());
    }

    public function definition(string $key): ?array
    {
        return $this->definitions()[$key] ?? null;
    }

    /**
     * Grupos ya ordenados (orden de primera aparición en definitions()).
     */
    public function groups(): array
    {
        $groups = [];
        foreach ($this->definitions() as $key => $definition) {
            $group = $definition['group'];
            if (! isset($groups[$group])) {
                $groups[$group] = ['key' => $group, 'label' => $this->groupLabel($group)];
            }
            $groups[$group]['settings'][] = ['key' => $key] + $definition;
        }

        return array_values($groups);
    }

    public function cast(string $key, mixed $value): mixed
    {
        $definition = $this->definition($key);

        return match ($definition['type'] ?? 'string') {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'int' => (int) $value,
            'array' => $this->parseArray($value),
            default => (string) $value,
        };
    }

    protected function parseArray(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', $value), fn ($item) => $item !== ''));
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $value)), fn ($item) => $item !== ''));
    }

    protected function groupLabel(string $group): string
    {
        return match ($group) {
            'general' => 'General',
            'financial' => 'Finanzas',
            'qr_labels' => 'QR, Etiquetas y Archivos',
            'notifications' => 'Notificaciones',
            default => ucfirst($group),
        };
    }
}
