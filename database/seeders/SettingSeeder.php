<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    private array $settings = [
        ['key' => 'app.name', 'value' => 'IAM Manage IT', 'group' => 'general'],
        ['key' => 'app.timezone', 'value' => 'America/Argentina/Buenos_Aires', 'group' => 'general'],
        ['key' => 'app.currency', 'value' => 'ARS', 'group' => 'financial'],
        ['key' => 'app.date_format', 'value' => 'd/m/Y', 'group' => 'general'],
        ['key' => 'financial.tax_rate', 'value' => '21', 'group' => 'financial'],
        ['key' => 'financial.invoice_prefix', 'value' => 'FC-', 'group' => 'financial'],
        // Fase 7 — QR / Labels / Documents (D028).
        ['key' => 'qr.url_template', 'value' => '', 'group' => 'qr_labels'],
        ['key' => 'qr.public_fields', 'value' => ['internal_code', 'equipment_type', 'brand', 'model', 'organization', 'contact_message'], 'group' => 'qr_labels'],
        ['key' => 'labels.default_text', 'value' => 'Equipo registrado — IAM Manage IT', 'group' => 'qr_labels'],
        ['key' => 'files.allowed_mimes', 'value' => ['jpg', 'png', 'pdf'], 'group' => 'qr_labels'],
        ['key' => 'files.max_size_kb', 'value' => 8192, 'group' => 'qr_labels'],
        // Fase 8 — Notificaciones (#36). Email opt-in: canal mail solo si se habilita (D030).
        ['key' => 'notifications.email_enabled', 'value' => false, 'group' => 'notifications'],
    ];

    public function run(): void
    {
        foreach ($this->settings as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
