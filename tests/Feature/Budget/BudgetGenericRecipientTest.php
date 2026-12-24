<?php

namespace Tests\Feature\Budget;

use App\Models\Budget;
use App\Models\Client;
use App\Services\BudgetService;

/**
 * POST-F9 UI/Budgets #2.3 — Destinatario GENÉRICO del presupuesto (D066).
 *
 * `budgets.client_id` es NULLABLE y se agrega `budgets.client_name`: exactamente UNA de las
 * dos modalidades define el destinatario. Un presupuesto genérico NO obliga a que el
 * destinatario esté registrado como cliente en el sistema.
 */
class BudgetGenericRecipientTest extends BudgetTestCase
{
    public function test_client_id_is_nullable_so_free_text_recipient_can_be_saved(): void
    {
        $budget = $this->createViaHttp([
            'client_id' => null,
            'client_name' => 'Sr. Juan Pérez (consignatario)',
            'items' => [$this->line()],
        ]);

        $this->assertNull($budget->client_id, 'El presupuesto genérico no debe forzar client_id.');
        $this->assertSame('Sr. Juan Pérez (consignatario)', $budget->client_name);
    }

    public function test_free_text_recipient_does_not_create_or_link_a_client(): void
    {
        $user = $this->userWith(['budgets.create']);

        // budgetPayload() crea un cliente por defecto; se cuenta DESPUÉS de armarlo.
        $payload = $this->budgetPayload([
            'client_id' => null,
            'client_name' => 'Empresa sin cargar',
            'items' => [$this->line()],
        ]);
        $before = Client::count();

        $this->actingAs($user)->post(route('budgets.store'), $payload)->assertRedirect();

        $budget = Budget::latest('id')->firstOrFail();

        $this->assertSame($before, Client::count(), 'No debe crearse un cliente implícito.');
        $this->assertFalse($budget->hasRegisteredClient());
        $this->assertNull($budget->client_id);
        $this->assertSame('Empresa sin cargar', $budget->clientLabel());
    }

    public function test_registered_client_is_accepted_and_free_text_is_discarded(): void
    {
        $client = $this->client();

        $budget = $this->createViaHttp([
            'client_id' => $client->id,
            'client_name' => null,
            'items' => [$this->line()],
        ]);

        $this->assertSame($client->id, $budget->client_id);
        $this->assertNull($budget->client_name, 'Con cliente registrado no se guarda texto libre.');
        $this->assertTrue($budget->hasRegisteredClient());
    }

    public function test_selected_client_wins_when_service_receives_both(): void
    {
        // La capa HTTP ya rechaza ambas modalidades (StoreBudgetRequest::after).
        // Aquí se verifica la garantía del servicio: con cliente, el texto libre se descarta.
        $client = $this->client();

        $budget = app(BudgetService::class)->create([
            'client_id' => $client->id,
            'client_name' => 'Texto que se descarta',
            'discount_total' => 0,
            'tax_rate' => null,
        ], [$this->line()], null);

        $this->assertSame($client->id, $budget->client_id);
        $this->assertNull($budget->client_name, 'Las modalidades son excluyentes (D066).');
    }

    public function test_requiring_at_least_one_recipient_is_enforced(): void
    {
        $user = $this->userWith(['budgets.create']);

        $response = $this->actingAs($user)->post(route('budgets.store'), $this->budgetPayload([
            'client_id' => null,
            'client_name' => '   ',
            'items' => [$this->line()],
        ]));

        $response->assertSessionHasErrors('client_id');
        $this->assertSame(0, Budget::count());
    }

    public function test_client_and_free_text_together_are_rejected_with_comprehensible_message(): void
    {
        $user = $this->userWith(['budgets.create']);
        $client = $this->client();

        $response = $this->actingAs($user)->post(route('budgets.store'), $this->budgetPayload([
            'client_id' => $client->id,
            'client_name' => 'Otro destinatario',
            'items' => [$this->line()],
        ]));

        $response->assertSessionHasErrors(['client_name' => 'No puede elegir un cliente registrado y escribir texto libre a la vez.']);
        $this->assertSame(0, Budget::count());
    }

    public function test_generic_recipient_can_be_updated_in_draft(): void
    {
        $user = $this->userWith(['budgets.create', 'budgets.update']);
        $budget = $this->createViaHttp([
            'client_id' => null,
            'client_name' => 'Destinatario original',
            'items' => [$this->line()],
        ]);

        $this->actingAs($user)->put(route('budgets.update', $budget), $this->budgetPayload([
            'client_id' => null,
            'client_name' => 'Destinatario corregido',
            'items' => [$this->line()],
        ]))->assertRedirect(route('budgets.show', $budget));

        $budget->refresh();
        $this->assertSame('Destinatario corregido', $budget->client_name);
    }

    public function test_partial_update_without_recipient_keys_preserves_existing_free_text(): void
    {
        $user = $this->userWith(['budgets.update']);

        $budget = $this->createViaHttp([
            'client_id' => null,
            'client_name' => 'Consignatario a conservar',
            'items' => [$this->line()],
        ]);

        // Se envía solo `notes`: no debe perder el destinatario capturado.
        $this->actingAs($user)->put(route('budgets.update', $budget), [
            'notes' => 'Solo cambio de notas',
        ])->assertRedirect();

        $budget->refresh();
        $this->assertSame('Consignatario a conservar', $budget->client_name);
        $this->assertSame('Solo cambio de notas', $budget->notes);
    }

    public function test_partial_update_without_recipient_keys_preserves_registered_client(): void
    {
        $user = $this->userWith(['budgets.update']);
        $client = $this->client();

        $budget = $this->createViaHttp([
            'client_id' => $client->id,
            'items' => [$this->line()],
        ]);

        $this->actingAs($user)->put(route('budgets.update', $budget), [
            'notes' => 'Solo cambio de notas',
        ])->assertRedirect();

        $budget->refresh();
        $this->assertSame($client->id, $budget->client_id);
    }

    public function test_free_text_recipient_requires_registered_client_before_conversion(): void
    {
        $user = $this->userWith(['budgets.create', 'budgets.send', 'budgets.approve', 'budgets.convert']);

        $budget = $this->createViaHttp([
            'client_id' => null,
            'client_name' => 'Sin cliente registrado',
            'items' => [$this->line()],
        ]);

        $this->actingAs($user)->post(route('budgets.send', $budget))->assertRedirect();
        $this->actingAs($user)->post(route('budgets.approve', $budget))->assertRedirect();

        $this->actingAs($user)->post(route('budgets.convert', $budget))
            ->assertSessionHas('error');

        $budget->refresh();
        $this->assertNull($budget->converted_service_id);
    }

    public function test_budget_search_matches_number_and_free_text_recipient(): void
    {
        $budget = $this->createViaHttp([
            'client_id' => null,
            'client_name' => 'Consignatario Buscable',
            'items' => [$this->line()],
        ]);

        $found = Budget::search('Buscable')->pluck('id');
        $this->assertContains($budget->id, $found);

        $byNumber = Budget::search($budget->number)->pluck('id');
        $this->assertContains($budget->id, $byNumber);
    }

    public function test_forms_offer_client_search_and_free_text_without_laboratory_entry(): void
    {
        $user = $this->userWith(['budgets.create']);

        $response = $this->actingAs($user)->get(route('budgets.create'));
        $response->assertOk();
        $response->assertSee('Buscar cliente existente');
        $response->assertSee('Escribir en texto libre');
        $response->assertSee('name="client_id"', false);
        $response->assertSee('name="client_name"', false);
        $response->assertDontSee('Ingreso de laboratorio');
        $response->assertDontSee('name="laboratory_entry_id"', false);
    }

    public function test_create_form_shows_issue_date_as_fecha_and_automatic_number(): void
    {
        $user = $this->userWith(['budgets.create']);

        $this->actingAs($user)->get(route('budgets.create'))
            ->assertOk()
            ->assertSee('Se asigna automáticamente')
            ->assertSee('Fecha', false)
            ->assertDontSee('Fecha de emisión');
    }

    public function test_client_options_are_exposed_for_the_search_picker(): void
    {
        $user = $this->userWith(['budgets.create']);
        $this->companyClient('ACME Industrial');

        // El catálogo viaja como payload JSON para el buscador Alpine: se verifica
        // el dato disponible en el HTML, no una etiqueta <option> (ya no hay <select>).
        $response = $this->actingAs($user)->get(route('budgets.create'));
        $response->assertOk();
        $response->assertSee('ACME Industrial', false);
        $response->assertDontSee('name="client_id" required', false);
    }

    public function test_client_picker_is_not_a_required_select(): void
    {
        $user = $this->userWith(['budgets.create']);

        $this->actingAs($user)->get(route('budgets.create'))
            ->assertOk()
            ->assertSee('type="hidden" name="client_id"', false);
    }

    protected function line(array $overrides = []): array
    {
        return array_merge([
            'kind' => 'labor',
            'description' => 'Mano de obra genérica',
            'quantity' => 1,
            'unit_price' => 1000,
            'discount_pct' => 0,
        ], $overrides);
    }

    protected function createViaHttp(array $data): Budget
    {
        $user = $this->userWith(['budgets.create']);

        $this->actingAs($user)
            ->post(route('budgets.store'), $this->budgetPayload($data))
            ->assertRedirect();

        return Budget::latest('id')->firstOrFail();
    }
}
