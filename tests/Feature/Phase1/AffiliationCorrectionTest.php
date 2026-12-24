<?php

namespace Tests\Feature\Phase1;

use App\Enums\AffiliationStatus;
use App\Models\Affiliation;
use App\Models\Client;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * POST-F9 #3: edición y baja de afiliaciones.
 * - Edición de datos contractuales (start/end, facturación, documentos, notas).
 * - monthly_amount CONGELADO (D023): no editable; client_id/plan_id no cambian por update.
 * - Baja = CANCELACIÓN (eliminación lógica): historial y movimientos se conservan (D016).
 */
class AffiliationCorrectionTest extends Phase1TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['affiliations']);
    }

    private function editablePayload(Affiliation $affiliation): array
    {
        return [
            'start_date' => $affiliation->start_date->toDateString(),
            'end_date' => $affiliation->end_date?->toDateString(),
            'billing_frequency' => $affiliation->billing_frequency->value,
            'charging_mode' => $affiliation->charging_mode->value,
            'billing_day' => $affiliation->billing_day,
            'early_payment_discount_pct' => $affiliation->early_payment_discount_pct ?? 0,
            'late_surcharge_pct' => $affiliation->late_surcharge_pct ?? 0,
            'notes' => $affiliation->notes ?? 'Actualizada',
        ];
    }

    public function test_edit_renders_for_allowed_user(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);
        $affiliation = Affiliation::factory()->create();

        $this->actingAs($user)->get(route('affiliations.edit', $affiliation))
            ->assertOk()
            ->assertSee('Editar afiliación');
    }

    public function test_update_changes_billing_fields_but_not_frozen_amount(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);
        $affiliation = Affiliation::factory()->create();
        $payload = $this->editablePayload($affiliation);
        $payload['billing_day'] = 15;
        $payload['notes'] = 'Nueva nota';
        $payload['monthly_amount'] = 1; // intento de manipular el valor congelado

        $this->actingAs($user)
            ->put(route('affiliations.update', $affiliation), $payload)
            ->assertRedirect(route('affiliations.show', $affiliation));

        $affiliation->refresh();
        $this->assertSame(15, $affiliation->billing_day);
        $this->assertSame('Nueva nota', $affiliation->notes);
        // D023: el monto congelado no se toca aunque el payload lo intente.
        $this->assertNotSame('1.00', $affiliation->monthly_amount);
    }

    public function test_update_ignores_plan_and_client_changes(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);
        $affiliation = Affiliation::factory()->create();
        $otherPlan = Plan::factory()->create();
        $otherClient = Client::factory()->create();

        $payload = $this->editablePayload($affiliation);
        $payload['plan_id'] = $otherPlan->id;
        $payload['client_id'] = $otherClient->id;

        $this->actingAs($user)
            ->put(route('affiliations.update', $affiliation), $payload)
            ->assertRedirect();

        $affiliation->refresh();
        $this->assertNotEquals($otherPlan->id, $affiliation->plan_id);
        $this->assertNotEquals($otherClient->id, $affiliation->client_id);
    }

    public function test_update_rejects_free_text_affiliation_number(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);
        $affiliation = Affiliation::factory()->create();

        $payload = $this->editablePayload($affiliation);
        $payload['affiliation_number'] = '20-123';

        $this->actingAs($user)
            ->put(route('affiliations.update', $affiliation), $payload)
            ->assertSessionHasErrors('affiliation_number');
    }

    public function test_update_document_type_rederives_number(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);
        // Persona con DNI y CUIT: permite alternar la dimensión del documento.
        $client = Client::factory()->create(['dni' => '30123456', 'cuit' => '20301234561']);
        $affiliation = Affiliation::factory()->create([
            'client_id' => $client->id,
            'document_type' => 'dni',
            'affiliation_number' => '03012345',
        ]);

        $affiliation->forceFill(['document_type' => 'dni', 'affiliation_number' => '30123456'])->saveQuietly();

        $payload = $this->editablePayload($affiliation);
        $payload['document_type'] = 'cuit';

        $this->actingAs($user)
            ->put(route('affiliations.update', $affiliation), $payload)
            ->assertRedirect();

        $affiliation->refresh();
        $this->assertSame('cuit', $affiliation->document_type);
        $this->assertSame('20301234561', $affiliation->affiliation_number);
    }

    public function test_update_requires_update_permission(): void
    {
        $user = $this->userWith(['affiliations.view']);
        $affiliation = Affiliation::factory()->create();

        $this->actingAs($user)
            ->put(route('affiliations.update', $affiliation), $this->editablePayload($affiliation))
            ->assertForbidden();
    }

    public function test_destroy_active_cancels_and_keeps_history(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.delete']);
        $affiliation = Affiliation::factory()->create();

        $this->actingAs($user)
            ->delete(route('affiliations.destroy', $affiliation))
            ->assertRedirect()
            ->assertSessionHas('success');

        $affiliation->refresh();
        $this->assertTrue($affiliation->status === AffiliationStatus::Cancelled);
        // El registro sigue existiendo (el historial financiero no se destruye).
        $this->assertDatabaseHas('affiliations', ['id' => $affiliation->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('affiliation_status_histories', [
            'affiliation_id' => $affiliation->id,
            'to_status' => 'cancelled',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'affiliations.affiliation.status_changed',
            'user_id' => $user->id,
        ]);
    }

    public function test_destroy_suspended_cancels(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.delete']);
        $affiliation = Affiliation::factory()->suspended()->create();

        $this->actingAs($user)
            ->delete(route('affiliations.destroy', $affiliation))
            ->assertRedirect()
            ->assertSessionHas('success');

        $affiliation->refresh();
        $this->assertTrue($affiliation->status === AffiliationStatus::Cancelled);
    }

    public function test_destroy_terminal_affiliation_is_blocked(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.delete']);
        $finished = Affiliation::factory()->finished()->create();

        $this->actingAs($user)
            ->delete(route('affiliations.destroy', $finished))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_destroy_requires_delete_permission(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);
        $affiliation = Affiliation::factory()->create();

        $this->actingAs($user)
            ->delete(route('affiliations.destroy', $affiliation))
            ->assertForbidden();
    }

    public function test_update_is_audited(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);
        $affiliation = Affiliation::factory()->create();

        $this->actingAs($user)
            ->put(route('affiliations.update', $affiliation), $this->editablePayload($affiliation))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'affiliations.affiliation.updated',
            'subject_type' => Affiliation::class,
            'subject_id' => $affiliation->id,
            'user_id' => $user->id,
        ]);
    }
}
