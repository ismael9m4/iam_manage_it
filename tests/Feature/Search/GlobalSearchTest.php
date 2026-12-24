<?php

namespace Tests\Feature\Search;

use App\Enums\ClientType;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\EquipmentType;
use Tests\Feature\F8\F8TestCase;

/**
 * Búsqueda global Fase 8 (#35, D032): habilitada solo con reports.search (Gate sin
 * bypass) y cada grupo de resultados respeta el permiso de módulo del tipo.
 */
class GlobalSearchTest extends F8TestCase
{
    private function company(string $name, string $cuit): Client
    {
        return Client::factory()->create([
            'type' => ClientType::Company,
            'company_name' => $name,
            'trade_name' => $name,
            'cuit' => $cuit,
            'dni' => null,
        ]);
    }

    public function test_search_page_requires_authentication(): void
    {
        $this->get('/search')->assertRedirect(route('login'));
    }

    public function test_search_finds_client_by_company_name(): void
    {
        $this->enableModules(['clients']);
        $user = $this->userWith(['reports.search', 'clients.view']);

        $this->company('Zapata S.A.', '30-71111111-5');

        $this->actingAs($user)
            ->get('/search?q=zapata')
            ->assertOk()
            ->assertSee('Zapata S.A.');
    }

    public function test_search_finds_client_by_document(): void
    {
        $this->enableModules(['clients']);
        $user = $this->userWith(['reports.search', 'clients.view']);

        $this->company('Fontanella S.R.L.', '30-72222222-6');

        $this->actingAs($user)
            ->get('/search?q=30-72222222')
            ->assertOk()
            ->assertSee('Fontanella S.R.L.');
    }

    public function test_search_requires_minimum_two_characters(): void
    {
        $this->enableModules(['clients']);
        $user = $this->userWith(['reports.search', 'clients.view']);

        $this->company('ACME S.A.', '30-73333333-7');

        $this->actingAs($user)
            ->get('/search?q=a')
            ->assertOk()
            ->assertDontSee('ACME');
    }

    public function test_search_does_not_leak_full_document(): void
    {
        $this->enableModules(['clients']);
        $user = $this->userWith(['reports.search', 'clients.view']);

        $this->company('Segura S.A.', '30-74444444-8');

        $this->actingAs($user)
            ->get('/search?q=30-74444444')
            ->assertOk()
            ->assertSee('Segura S.A.')
            // D09 (F9-C): el subtítulo sale enmascarado; el CUIT completo jamás aparece.
            ->assertDontSee('30-74444444-8');
    }

    public function test_search_requires_reports_search_permission(): void
    {
        $this->enableModules(['clients']);
        // Sin reports.search: la página se ve pero sin resultados.
        $user = $this->userWith(['clients.view']);

        $this->company('Zapata S.A.', '30-71111111-5');

        $this->actingAs($user)
            ->get('/search?q=zapata')
            ->assertOk()
            ->assertDontSee('Zapata S.A.');
    }

    public function test_search_respects_module_permissions(): void
    {
        $this->enableModules(['clients', 'equipment']);
        // Tiene equipment.view pero NO clients.view → solo llega el grupo Equipos.
        $user = $this->userWith(['reports.search', 'equipment.view']);

        $this->company('Zapata S.A.', '30-71111111-5');
        Equipment::factory()->create([
            'internal_code' => 'EQ-DEMO-0001',
            'equipment_type_id' => EquipmentType::factory(),
        ]);

        $this->actingAs($user)
            ->get('/search?q=EQ-DEMO')
            ->assertOk()
            ->assertSee('EQ-DEMO-0001')
            ->assertDontSee('Zapata S.A.');
    }
}
