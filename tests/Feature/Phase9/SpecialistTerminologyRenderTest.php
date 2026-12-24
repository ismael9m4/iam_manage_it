<?php

namespace Tests\Feature\Phase9;

use App\Models\Module;
use App\Models\Specialist;
use Database\Seeders\ModuleSeeder;

/**
 * F9-D: terminología visible — vistas / labels del módulo Specialists usan "Técnico(s)".
 * Clases/tablas/rutas/permisos NO se renombran (solo labels visibles, ver DECISIONS.md F9-D).
 */
class SpecialistTerminologyRenderTest extends Phase9TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['specialists']);

        // Módulo con el label aprobado "Técnicos" (como queda tras ModuleSeeder).
        Module::query()->where('key', 'specialists')->update(['name' => 'Técnicos']);
    }

    public function test_index_renders_tecnico_terminology(): void
    {
        $this->actingAs($this->userWith(['specialists.view', 'specialists.create']));

        Specialist::factory()->create(['first_name' => 'Juan', 'last_name' => 'Pérez']);

        $response = $this->get(route('specialists.index'));

        $response->assertOk();
        $response->assertSee('Técnicos');
        $response->assertSee('+ Nuevo técnico');
        $response->assertDontSee('Especialistas');
    }

    public function test_show_renders_tecnico_terminology(): void
    {
        $this->actingAs($this->userWith(['specialists.view']));

        $specialist = Specialist::factory()->create(['first_name' => 'Ana', 'last_name' => 'Gómez']);

        $response = $this->get(route('specialists.show', $specialist));

        $response->assertOk();
        $response->assertSee('Técnico');
        $response->assertDontSee('Especialista');
    }

    public function test_create_and_edit_render_tecnico_terminology(): void
    {
        $this->actingAs($this->userWith(['specialists.create', 'specialists.update']));

        $specialist = Specialist::factory()->create();

        $this->get(route('specialists.create'))
            ->assertOk()
            ->assertSee('Nuevo técnico')
            ->assertDontSee('Nuevo especialista');

        $this->get(route('specialists.edit', $specialist))
            ->assertOk()
            ->assertSee('Editar técnico')
            ->assertDontSee('Editar especialista');
    }

    public function test_module_seeder_sets_tecnico_label(): void
    {
        Module::query()->where('key', 'specialists')->update(['name' => 'Especialistas']);

        (new ModuleSeeder)->run();

        $this->assertSame('Técnicos', Module::where('key', 'specialists')->value('name'));
    }
}
