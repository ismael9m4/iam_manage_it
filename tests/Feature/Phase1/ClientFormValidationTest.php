<?php

namespace Tests\Feature\Phase1;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * CLIENT + AFFILIATION TYPES AUDIT — Parte A.
 *
 * Regresión del "alta de cliente que falla silenciosamente": los errores de
 * validación DEBEN ser visibles (resumen + por campo), el formulario DEBE
 * conservar los datos (incluido el panel Persona/Empresa) y los errores
 * internos DEBEN mostrarse como mensaje seguro sin filtrar detalles.
 */
class ClientFormValidationTest extends Phase1TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['clients']);
    }

    public function test_create_view_defaults_to_old_type_after_failed_company_submit(): void
    {
        $user = $this->userWith(['clients.view', 'clients.create']);
        $this->actingAs($user);

        // Escenario exacto del reporte: alta de Empresa sin CUIT -> la vista debe
        // volver con el panel Empresa activo (x-data respeta old('type')).
        $this->post(route('clients.store'), [
            'type' => 'company',
            'company_name' => 'EmpresaSonda',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('cuit')
            ->assertSessionHasInput('type', 'company')
            ->assertSessionHasInput('company_name', 'EmpresaSonda');

        $this->assertDatabaseMissing('clients', ['company_name' => 'EmpresaSonda']);

        $this->get(route('clients.create'))
            ->assertOk()
            ->assertSee('No se pudo registrar el cliente', false)
            ->assertSee('El CUIT es obligatorio para clientes empresa.', false)
            ->assertSee('value="EmpresaSonda"', false)
            ->assertSee('id="field-cuit"', false);
    }

    public function test_person_must_have_dni_or_cuit_and_errors_are_visible(): void
    {
        $user = $this->userWith(['clients.view', 'clients.create']);
        $this->actingAs($user);

        $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'SinDoc',
            'last_name' => 'X',
        ])
            ->assertSessionHasErrors('dni')
            ->assertSessionHasInput('first_name', 'SinDoc');

        $this->get(route('clients.create'))
            ->assertOk()
            ->assertSee('El cliente persona debe tener al menos DNI o CUIT.', false)
            ->assertSee('value="SinDoc"', false);
    }

    public function test_invalid_email_shows_error_and_preserves_other_input(): void
    {
        $user = $this->userWith(['clients.view', 'clients.create']);
        $this->actingAs($user);

        $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'MailBad',
            'dni' => '22123456',
            'email' => 'not-an-email',
        ])
            ->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', 'not-an-email')
            ->assertSessionHasInput('first_name', 'MailBad');

        $this->get(route('clients.create'))
            ->assertOk()
            ->assertSee('not-an-email', false);
    }

    public function test_duplicate_dni_is_allowed_by_design(): void
    {
        $user = $this->userWith(['clients.view', 'clients.create']);
        $this->actingAs($user);

        Client::factory()->create(['dni' => '20123456']);

        $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'Segundo',
            'dni' => '20123456',
        ])->assertRedirect();

        $this->assertDatabaseHas('clients', ['first_name' => 'Segundo', 'dni' => '20123456']);
    }

    public function test_internal_error_is_logged_and_shown_without_sensitive_details(): void
    {
        $user = $this->userWith(['clients.view', 'clients.create']);
        $this->actingAs($user);

        // Simula una excepción controlada durante la persistencia.
        Client::creating(function () {
            throw new \RuntimeException('boom-interno-secreto');
        });

        $response = $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'FallaControlada',
            'dni' => '20123456',
        ]);

        $response
            ->assertRedirect()
            ->assertSessionHas('error', 'No se pudo registrar el cliente debido a un error interno. Intente nuevamente.')
            ->assertSessionHasInput('first_name', 'FallaControlada')
            ->assertDontSee('boom-interno-secreto', false)
            ->assertDontSee('SQLSTATE', false);

        $this->assertDatabaseMissing('clients', ['dni' => '20123456']);
    }

    public function test_edit_view_keeps_company_tab_and_shows_cuit_error(): void
    {
        $user = $this->userWith(['clients.view', 'clients.update']);
        $this->actingAs($user);

        $client = Client::factory()->company()->create(['cuit' => null]);

        $this->put(route('clients.update', $client), [
            'type' => 'company',
            'company_name' => 'EmpresaEditada',
            'trade_name' => 'X',
        ])
            ->assertSessionHasErrors('cuit')
            ->assertSessionHasInput('type', 'company');

        $this->get(route('clients.edit', $client))
            ->assertOk()
            ->assertSee('EmpresaEditada', false)
            ->assertSee('El CUIT es obligatorio para clientes empresa.', false);
    }
}
