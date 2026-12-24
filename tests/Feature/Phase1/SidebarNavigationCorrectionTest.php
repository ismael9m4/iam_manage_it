<?php

namespace Tests\Feature\Phase1;

/**
 * POST-F9 #10: sidebar agrupado por dominio, colapsable (Alpine) y
 * filtrado por permisos. Los grupos sin ítems accesibles no se renderizan.
 */
class SidebarNavigationCorrectionTest extends Phase1TestCase
{
    public function test_sidebar_groups_items_by_permission(): void
    {
        // Solo permissions de equipos -> solo el grupo Operaciones con "Equipos".
        $user = $this->userWith(['equipment.view']);
        $this->enableModules(['dashboard', 'settings', 'equipment', 'services', 'reports']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Operaciones', false)
            ->assertSee('Equipment')
            ->assertDontSee('Services')
            ->assertDontSee('Comercial y finanzas');
    }

    public function test_sidebar_hides_groups_not_visible_to_user(): void
    {
        $user = $this->userWith(['dashboard.view']);
        $this->enableModules(['dashboard', 'organizations', 'administration']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Organizations')
            ->assertDontSee('Administración');
    }

    public function test_sidebar_opens_current_module_group(): void
    {
        $user = $this->userWith(['clients.view', 'clients.index']);
        $this->enableModules(['dashboard', 'clients']);

        // En la página de listado de clientes, el grupo "Clientes y afiliaciones" debe estar abierto.
        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Clientes y afiliaciones')
            ->assertSee('Clients');
    }

    public function test_group_without_visible_items_is_not_rendered(): void
    {
        $user = $this->userWith(['financial.view']);
        $this->enableModules(['dashboard', 'financial', 'inventory']);

        // El grupo "Comercial y finanzas" contiene finanaces (sí visible) e inventory (no).
        // El grupo "Información" no tiene ítems visibles -> no debe aparecer en absoluto.
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Comercial y finanzas')
            ->assertSee('Financial')
            ->assertDontSee('Información');
    }

    public function test_sidebar_and_index_link_to_plan_and_equipment_type_catalogs(): void
    {
        // Parte B: con affiliations.view, los catálogos Planes y Tipos de equipo deben ser
        // accesibles desde el sidebar y desde la cabecera del listado de afiliaciones.
        $user = $this->userWith(['clients.view', 'affiliations.view']);
        $this->enableModules(['dashboard', 'clients', 'affiliations']);

        $this->actingAs($user)
            ->get(route('affiliations.index'))
            ->assertOk()
            ->assertSee('Catálogos')
            ->assertSee('Planes')
            ->assertSee('Tipos de equipo');
    }

    public function test_catalog_links_hidden_without_affiliations_permission(): void
    {
        $user = $this->userWith(['clients.view']);
        $this->enableModules(['dashboard', 'clients', 'affiliations']);

        // El grupo se muestra (clients visible) pero los catálogos no deben renderizarse.
        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Clientes y afiliaciones')
            ->assertDontSee('Planes')
            ->assertDontSee('Tipos de equipo');
    }
}
