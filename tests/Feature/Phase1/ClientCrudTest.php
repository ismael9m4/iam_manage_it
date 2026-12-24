<?php

namespace Tests\Feature\Phase1;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ClientCrudTest extends Phase1TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['clients']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('clients.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $this->actingAs($this->userWith([]));
        $this->get(route('clients.index'))->assertForbidden();
    }

    public function test_index_lists_and_searches_clients(): void
    {
        $user = $this->userWith(['clients.view']);
        $this->actingAs($user);

        Client::factory()->count(3)->create();
        Client::factory()->create(['type' => 'company', 'company_name' => 'ACME S.A.']);

        $this->get(route('clients.index'))->assertOk()->assertSee('ACME S.A.');

        $this->get(route('clients.index', ['q' => 'ACME']))->assertOk()->assertSee('ACME S.A.');
        $this->get(route('clients.index', ['q' => 'noexiste']))->assertOk()->assertSee('No se encontraron');
    }

    public function test_store_creates_person_client_and_contacts(): void
    {
        $this->actingAs($this->userWith(['clients.view', 'clients.create']));

        $response = $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'Juan',
            'last_name' => 'Pérez',
            'dni' => '20123456',
            'email' => 'juan@example.com',
            'contacts' => [
                ['name' => 'María', 'role' => 'Asistente', 'email' => 'maria@example.com', 'phone' => '123'],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('clients', ['first_name' => 'Juan']);
        $client = Client::where('first_name', 'Juan')->first();
        $this->assertSame('active', $client->status->value);
        $this->assertCount(1, $client->contacts);
    }

    public function test_store_requires_company_name_for_company(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), ['type' => 'company'])
            ->assertSessionHasErrors('company_name');
    }

    public function test_show_displays_client_details(): void
    {
        $this->actingAs($this->userWith(['clients.view']));

        $client = Client::factory()->company()->create(['company_name' => 'Empresa Demo']);

        $this->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Empresa Demo');
    }

    public function test_update_modifies_client(): void
    {
        $this->actingAs($this->userWith(['clients.view', 'clients.update']));

        $client = Client::factory()->company()->create(['company_name' => 'Antes']);

        $this->put(route('clients.update', $client), [
            'type' => 'company',
            'company_name' => 'Después',
            'trade_name' => 'Trade Nuevo',
        ])->assertRedirect(route('clients.show', $client));

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'company_name' => 'Después']);
    }

    public function test_destroy_soft_deletes_and_restore_recovers(): void
    {
        $this->actingAs($this->userWith(['clients.view', 'clients.delete', 'clients.restore']));

        $client = Client::factory()->create();

        $this->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'));

        $this->assertSoftDeleted('clients', ['id' => $client->id]);

        $this->patch(route('clients.restore', $client))
            ->assertRedirect(route('clients.show', $client));

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'deleted_at' => null]);
    }
}
