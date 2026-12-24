<?php

namespace Tests\Feature\F9A;

use App\Models\Module;

/**
 * Fase 9-A Administration (D041): hub, gestión de módulos y módulos críticos.
 */
class AdministrationModuleTest extends F9ATestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['administration', 'dashboard']);
    }

    public function test_hub_requires_administration_view(): void
    {
        $this->actingAs($this->userWith(['dashboard.view']));

        $this->get(route('administration.index'))->assertForbidden();
    }

    public function test_hub_renders_for_authorized_user(): void
    {
        $this->actingAs($this->userWith(['administration.view']))
            ->get(route('administration.index'))
            ->assertOk();
    }

    public function test_modules_list_requires_modules_update(): void
    {
        $this->actingAs($this->userWith(['administration.view']));

        $this->get(route('administration.modules'))->assertForbidden();
    }

    public function test_modules_list_renders(): void
    {
        $this->actingAs($this->userWith(['administration.modules.update']))
            ->get(route('administration.modules'))
            ->assertOk()
            ->assertSee('administration', false)
            ->assertSee('dashboard', false);
    }

    public function test_toggle_flips_module_state_and_audits(): void
    {
        $module = Module::create([
            'key' => 'spare_parts',
            'name' => 'Repuestos',
            'description' => 'Catálogo de repuestos y proveedores',
            'enabled' => false,
            'sort_order' => 18,
        ]);

        $this->actingAs($this->userWith(['administration.modules.update']))
            ->patch(route('administration.modules.toggle', $module))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($module->fresh()->enabled);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'administration.modules.toggle',
            'module' => 'administration',
            'subject_type' => Module::class,
            'subject_id' => $module->id,
        ]);
    }

    public function test_cannot_toggle_administration_module(): void
    {
        $administration = Module::where('key', 'administration')->first();

        $this->actingAs($this->userWith(['administration.modules.update']))
            ->patch(route('administration.modules.toggle', $administration))
            ->assertForbidden();

        $this->assertTrue($administration->fresh()->enabled);
    }

    public function test_cannot_toggle_dashboard_module(): void
    {
        $dashboard = Module::where('key', 'dashboard')->first();

        $this->actingAs($this->userWith(['administration.modules.update']))
            ->patch(route('administration.modules.toggle', $dashboard))
            ->assertForbidden();

        $this->assertTrue($dashboard->fresh()->enabled);
    }
}
