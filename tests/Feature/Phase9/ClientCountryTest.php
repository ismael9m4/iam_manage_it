<?php

namespace Tests\Feature\Phase9;

use App\Models\Client;
use App\Models\Country;

/**
 * F9-B: catálogo de países + dropdown + validación exists:countries,code.
 * Regresión: crear/editar cliente sin país (o vacío) NO debe devolver 502 en PostgreSQL
 * (SQLSTATE[23502] NOT NULL) — address_country es nullable y el request lo admite.
 */
class ClientCountryTest extends Phase9TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['clients']);

        // El catálogo se siembra manualmente (los Feature tests no corren seeders).
        Country::firstOrCreate(['code' => 'AR'], ['name' => 'Argentina', 'active' => true]);
        Country::firstOrCreate(['code' => 'UY'], ['name' => 'Uruguay', 'active' => true]);
    }

    public function test_create_client_without_country_does_not_502(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        // Campo omitido: no se envía address_country → aplica DEFAULT 'AR' (sin error).
        $response = $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'Sin',
            'last_name' => 'País',
            'dni' => '20123456',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('clients', ['first_name' => 'Sin', 'address_country' => 'AR']);
    }

    public function test_create_client_with_empty_country_is_null(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        // Regresión 23502: '' → null explícito; con la columna nullable ya no es 502.
        $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'Vacío',
            'dni' => '20987654',
            'address_country' => '',
        ])->assertRedirect();

        $this->assertDatabaseHas('clients', ['first_name' => 'Vacío', 'address_country' => null]);
    }

    public function test_create_client_with_valid_country_persists(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), [
            'type' => 'company',
            'company_name' => 'ACME',
            'cuit' => '30-71111111-4',
            'address_country' => 'AR',
        ])->assertRedirect();

        $this->assertDatabaseHas('clients', ['company_name' => 'ACME', 'address_country' => 'AR']);
    }

    public function test_create_client_rejects_unknown_country(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'Inválido',
            'dni' => '20123456',
            'address_country' => 'ZZ',
        ])->assertSessionHasErrors('address_country');

        $this->assertDatabaseMissing('clients', ['first_name' => 'Inválido']);
    }

    public function test_update_client_clears_country(): void
    {
        $this->actingAs($this->userWith(['clients.update']));

        $client = Client::factory()->create(['address_country' => 'AR']);

        $this->put(route('clients.update', $client), [
            'type' => 'person',
            'first_name' => $client->first_name,
            'address_country' => '',
        ])->assertRedirect(route('clients.show', $client));

        $this->assertSame(null, $client->refresh()->address_country);
    }

    public function test_update_client_changes_country(): void
    {
        $this->actingAs($this->userWith(['clients.update']));

        $client = Client::factory()->create(['address_country' => 'AR']);

        $this->put(route('clients.update', $client), [
            'type' => 'person',
            'first_name' => $client->first_name,
            'address_country' => 'UY',
        ])->assertRedirect(route('clients.show', $client));

        $this->assertSame('UY', $client->refresh()->address_country);
    }

    public function test_update_client_rejects_unknown_country(): void
    {
        $this->actingAs($this->userWith(['clients.update']));

        $client = Client::factory()->create(['address_country' => 'AR']);

        $this->put(route('clients.update', $client), [
            'type' => 'person',
            'first_name' => $client->first_name,
            'address_country' => 'XX',
        ])->assertSessionHasErrors('address_country');

        $this->assertSame('AR', $client->refresh()->address_country);
    }

    public function test_create_view_renders_country_dropdown(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $response = $this->get(route('clients.create'));

        $response->assertOk();
        $response->assertSee('name="address_country"', false);
        $response->assertSee('Argentina');
        $response->assertSee('Uruguay');
    }

    public function test_edit_view_renders_selected_country(): void
    {
        $this->actingAs($this->userWith(['clients.update']));

        $client = Client::factory()->create(['address_country' => 'UY']);

        $this->get(route('clients.edit', $client))
            ->assertOk()
            ->assertSee('name="address_country"', false)
            ->assertSee('selected')
            ->assertSee('Uruguay');
    }

    public function test_country_is_optional_so_no_asterisk_on_label(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $html = $this->get(route('clients.create'))->assertOk()->getContent();

        $this->assertStringNotContainsString('País *', $html);
        $this->assertStringContainsString('Nombre *', $html);
    }
}
