<?php

namespace Tests\Feature\F9A;

use App\Models\Setting;

/**
 * Fase 9-A Settings (D040): whitelist estricta de keys, tipos y RBAC.
 * Reutiliza settings.view / settings.update (sin permisos nuevos).
 */
class SettingsAdminTest extends F9ATestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['settings']);
    }

    public function test_index_requires_settings_view(): void
    {
        $this->actingAs($this->userWith(['dashboard.view']));

        $this->get(route('settings.index'))->assertForbidden();
    }

    public function test_index_renders_grouped_settings(): void
    {
        $this->actingAs($this->userWith(['settings.view', 'settings.update']));

        $response = $this->get(route('settings.index'))
            ->assertOk()
            ->assertSee('General')
            ->assertSee('Finanzas')
            ->assertSee('QR, Etiquetas y Archivos')
            ->assertSee('Notificaciones')
            ->assertSee('Tasa de IVA (%)')
            ->assertSee('name="notifications.email_enabled"', false);

        $html = $response->getContent();
        $this->assertStringNotContainsString('APP_KEY', $html);
        $this->assertStringNotContainsString('DB_CONNECTION', $html);
    }

    public function test_update_requires_settings_update(): void
    {
        $this->actingAs($this->userWith(['settings.view']));

        $this->put(route('settings.update'), ['app.name' => 'X'])->assertForbidden();
    }

    public function test_update_persists_typed_values(): void
    {
        $this->actingAs($this->userWith(['settings.view', 'settings.update']));

        $this->put(route('settings.update'), $this->settingsPayload([
            'app.name' => 'IAM Org',
            'app.currency' => 'USD',
            'financial.tax_rate' => '10.5',
            'files.max_size_kb' => '4096',
            'files.allowed_mimes' => 'jpg, png, svg',
            'qr.public_fields' => 'model, serial',
            'notifications.email_enabled' => '1',
        ]))->assertRedirect()->assertSessionHas('success');

        $this->assertSame('IAM Org', Setting::get('app.name'));
        $this->assertSame('USD', Setting::get('app.currency'));
        $this->assertSame('10.5', Setting::get('financial.tax_rate'));
        $this->assertSame(4096, Setting::get('files.max_size_kb'));
        $this->assertSame(['jpg', 'png', 'svg'], Setting::get('files.allowed_mimes'));
        $this->assertSame(['model', 'serial'], Setting::get('qr.public_fields'));
        $this->assertTrue(Setting::get('notifications.email_enabled'));
    }

    public function test_update_unchecked_bool_stores_false(): void
    {
        Setting::set('notifications.email_enabled', true, 'notifications');

        $this->actingAs($this->userWith(['settings.view', 'settings.update']));

        // Checkbox ausente -> false (prepareForValidation); resto del form completo.
        $this->put(route('settings.update'), $this->settingsPayload())->assertRedirect();

        $this->assertFalse(Setting::get('notifications.email_enabled'));
    }

    public function test_update_rejects_invalid_numeric_value(): void
    {
        $this->actingAs($this->userWith(['settings.view', 'settings.update']));

        $this->put(route('settings.update'), $this->settingsPayload(['financial.tax_rate' => 'abc']))
            ->assertSessionHasErrors('financial.tax_rate');

        $this->assertNull(Setting::get('financial.tax_rate'));
    }

    public function test_update_ignores_unknown_keys(): void
    {
        $this->actingAs($this->userWith(['settings.view', 'settings.update']));

        $this->put(route('settings.update'), array_merge($this->settingsPayload(), [
            'APP_KEY' => 'leak',
            'DB_PASSWORD' => 'leak',
        ]))->assertRedirect();

        $this->assertNull(Setting::get('APP_KEY'));
        $this->assertNull(Setting::get('DB_PASSWORD'));

        $query = Setting::whereIn('key', ['APP_KEY', 'DB_PASSWORD'])->get();
        $this->assertCount(0, $query);
    }

    public function test_update_audits_changes(): void
    {
        $this->actingAs($this->userWith(['settings.view', 'settings.update']));

        $this->put(route('settings.update'), $this->settingsPayload(['app.name' => 'IAM Audit']))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'settings.update',
            'module' => 'settings',
        ]);
    }

    private function settingsPayload(array $overrides = []): array
    {
        return array_merge([
            'app.name' => 'IAM Manage IT',
            'app.timezone' => 'America/Argentina/Buenos_Aires',
            'app.date_format' => 'd/m/Y',
            'app.currency' => 'ARS',
            'financial.tax_rate' => '21',
            'financial.invoice_prefix' => 'FC-',
            'financial.grace_days' => '5',
            'financial.delinquent_min_debt' => '100',
            'qr.url_template' => '',
            'qr.public_fields' => 'internal_code, brand, model',
            'labels.default_text' => 'Equipo registrado',
            'files.allowed_mimes' => 'jpg, png, pdf',
            'files.max_size_kb' => '8192',
        ], $overrides);
    }
}
