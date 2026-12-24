<?php

namespace Tests\Feature\Phase1;

use App\Enums\AffiliationStatus;
use App\Models\Affiliation;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Country;
use App\Models\Plan;
use App\Services\AffiliationService;
use Illuminate\Validation\ValidationException;

/**
 * F9-C — Afiliaciones: DNI/CUIT (D01-D10).
 */
class AffiliationDocumentTest extends Phase1TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['clients', 'affiliations']);

        // El catálogo se siembra manualmente (los Feature tests no corren seeders).
        Country::firstOrCreate(['code' => 'AR'], ['name' => 'Argentina', 'active' => true]);
    }

    private function makePlan(float $price = 12000): Plan
    {
        return Plan::factory()->create(['monthly_price' => $price]);
    }

    private function makeAffiliation(Client $client, Plan $plan, ?string $documentType = null): Affiliation
    {
        return app(AffiliationService::class)->create($client, $plan, [
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 5,
            'document_type' => $documentType,
        ]);
    }

    // D01-A: la fuente de verdad del tipo de titular es clients.type.

    public function test_company_affiliation_uses_cuit(): void
    {
        $client = Client::factory()->company()->create(['cuit' => '30-71111111-4']);
        $affiliation = $this->makeAffiliation($client, $this->makePlan());

        $this->assertSame('cuit', $affiliation->fresh()->document_type);
        $this->assertSame('30711111114', $affiliation->fresh()->affiliation_number);
    }

    public function test_person_affiliation_uses_dni(): void
    {
        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => null]);
        $affiliation = $this->makeAffiliation($client, $this->makePlan());

        $this->assertSame('dni', $affiliation->fresh()->document_type);
        $this->assertSame('20123456', $affiliation->fresh()->affiliation_number);
    }

    // D02: el N.º de afiliación es el documento SÍNCRONO del cliente (no snapshot).

    public function test_affiliation_number_is_synced_not_a_snapshot(): void
    {
        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => null]);
        $affiliation = $this->makeAffiliation($client, $this->makePlan());

        $client->update(['dni' => '20987654']);

        $this->assertSame('20987654', $affiliation->fresh()->affiliation_number);
    }

    // D03: DNI solo dígitos, 7 u 8 dígitos; normalizado al guardar.

    public function test_dni_is_normalized_on_store(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'Ana',
            'dni' => '20.123.456',
            'address_country' => 'AR',
        ])->assertRedirect();

        $this->assertDatabaseHas('clients', ['first_name' => 'Ana', 'dni' => '20123456']);
    }

    public function test_dni_with_invalid_length_is_rejected(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'Corto',
            'dni' => '20123',
            'address_country' => 'AR',
        ])->assertSessionHasErrors('dni');

        $this->assertDatabaseMissing('clients', ['first_name' => 'Corto']);
    }

    // D04: CUIT normalizado + validación estructural (11 dígitos, prefijo), sin checksum.

    public function test_cuit_is_normalized_and_structurally_validated_on_store(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), [
            'type' => 'company',
            'company_name' => 'Valida S.A.',
            'cuit' => '30-71111111-4',
            'address_country' => 'AR',
        ])->assertRedirect();

        $this->assertDatabaseHas('clients', [
            'company_name' => 'Valida S.A.',
            'cuit' => '30711111114',
        ]);
    }

    public function test_cuit_with_invalid_prefix_is_rejected(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), [
            'type' => 'company',
            'company_name' => 'Prefijo Malo',
            'cuit' => '15711111115',
            'address_country' => 'AR',
        ])->assertSessionHasErrors('cuit');

        $this->assertDatabaseMissing('clients', ['company_name' => 'Prefijo Malo']);
    }

    public function test_cuit_with_wrong_length_is_rejected(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), [
            'type' => 'company',
            'company_name' => 'Corto CUIT',
            'cuit' => '30-71111111',
            'address_country' => 'AR',
        ])->assertSessionHasErrors('cuit');
    }

    // D05: persona con DNI y CUIT puede elegir; la elección se conserva.

    public function test_person_with_both_documents_can_choose_dni_or_cuit(): void
    {
        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => '30711111114']);
        $plan = $this->makePlan();

        $dniAff = $this->makeAffiliation($client, $plan, 'dni');
        $cuitAff = $this->makeAffiliation($client, $plan, 'cuit');

        $this->assertSame('dni', $dniAff->fresh()->document_type);
        $this->assertSame('20123456', $dniAff->fresh()->affiliation_number);
        $this->assertSame('cuit', $cuitAff->fresh()->document_type);
        $this->assertSame('30711111114', $cuitAff->fresh()->affiliation_number);
    }

    // D06: NO UNIQUE global; múltiples afiliaciones del mismo documento son válidas.

    public function test_multiple_affiliations_with_same_document_are_allowed(): void
    {
        $client = Client::factory()->create(['dni' => '20123456']);
        $plan = $this->makePlan();

        $this->makeAffiliation($client, $plan, 'dni');
        $this->makeAffiliation($client, $plan, 'dni');

        $this->assertSame(2, Affiliation::query()->where('client_id', $client->id)->count());
    }

    // D07: se bloquea la afiliación si falta el documento requerido.

    public function test_company_without_cuit_cannot_create_affiliation(): void
    {
        $plan = $this->makePlan();

        try {
            $this->makeAffiliation(Client::factory()->company()->create(['cuit' => null]), $plan);
            $this->fail('Se esperaba ValidationException.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $this->assertDatabaseCount('affiliations', 0);
    }

    public function test_person_without_document_cannot_create_affiliation(): void
    {
        $plan = $this->makePlan();

        try {
            $this->makeAffiliation(Client::factory()->create(['dni' => null, 'cuit' => null]), $plan);
            $this->fail('Se esperaba ValidationException.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $this->assertDatabaseCount('affiliations', 0);
    }

    // D08: actualización automática + transaccional + auditable.

    public function test_client_update_syncs_affiliations_and_audits(): void
    {
        $user = $this->userWith(['clients.view', 'clients.update']);
        $this->actingAs($user);

        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => null]);
        $affiliation = $this->makeAffiliation($client, $this->makePlan(), 'dni');

        $this->put(route('clients.update', $client), [
            'type' => 'person',
            'first_name' => $client->first_name,
            'dni' => '20987654',
        ])->assertRedirect(route('clients.show', $client));

        $this->assertSame('20987654', $affiliation->fresh()->affiliation_number);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'affiliations.affiliation.document_synced',
            'subject_type' => Affiliation::class,
            'subject_id' => $affiliation->id,
        ]);
    }

    public function test_dni_change_only_syncs_dni_affiliations(): void
    {
        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => '30711111114']);
        $plan = $this->makePlan();

        $dniAff = $this->makeAffiliation($client, $plan, 'dni');
        $cuitAff = $this->makeAffiliation($client, $plan, 'cuit');

        $client->update(['dni' => '20987654']);

        $this->assertSame('20987654', $dniAff->fresh()->affiliation_number);
        $this->assertSame('30711111114', $cuitAff->fresh()->affiliation_number);
    }

    // D09: enmascarado en UI/API + redacción en auditoría.

    public function test_client_show_page_masks_documents(): void
    {
        $this->actingAs($this->userWith(['clients.view']));

        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => null]);

        $this->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('20*****6')
            ->assertDontSee('20123456');
    }

    public function test_affiliation_show_page_masks_affiliation_number(): void
    {
        $this->actingAs($this->userWith(['affiliations.view']));

        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => null]);
        $affiliation = $this->makeAffiliation($client, $this->makePlan(), 'dni');

        $this->get(route('affiliations.show', $affiliation))
            ->assertOk()
            ->assertSee('DNI 20*****6')
            ->assertDontSee('20123456');
    }

    public function test_affiliation_create_view_has_no_free_text_number_and_masks_documents(): void
    {
        $this->actingAs($this->userWith(['affiliations.view', 'affiliations.create', 'clients.view']));

        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => null]);

        $this->get(route('affiliations.create'))
            ->assertOk()
            ->assertDontSee('name="affiliation_number"', false)
            ->assertDontSee('20123456');
    }

    public function test_audit_log_redacts_documents(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), [
            'type' => 'person',
            'first_name' => 'Auditado',
            'dni' => '20123456',
            'address_country' => 'AR',
        ])->assertRedirect();

        $log = AuditLog::where('action', 'clients.client.created')->latest('id')->first();
        $valuesAfter = $log->values_after;

        $this->assertSame('[REDACTED]', $valuesAfter['dni']);
        $this->assertSame('[REDACTED]', $valuesAfter['cuit']);
    }

    public function test_audit_log_redacts_affiliation_number(): void
    {
        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => null]);
        $this->makeAffiliation($client, $this->makePlan(), 'dni');

        $log = AuditLog::where('action', 'affiliations.affiliation.created')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame('[REDACTED]', $log->values_after['affiliation_number']);
        $this->assertSame('dni', $log->values_after['document_type']);
    }

    // D10: tercer tipo rechazado.

    public function test_third_client_type_is_rejected(): void
    {
        $this->actingAs($this->userWith(['clients.create']));

        $this->post(route('clients.store'), [
            'type' => 'organization',
            'first_name' => 'X',
        ])->assertSessionHasErrors('type');
    }

    // D07 vía HTTP: la afiliación sin documento se bloquea con error claro.

    public function test_store_affiliation_endpoint_blocks_client_without_document(): void
    {
        $this->actingAs($this->userWith(['affiliations.create']));

        $client = Client::factory()->create(['dni' => null, 'cuit' => null]);
        $plan = $this->makePlan();

        $this->post(route('affiliations.store'), [
            'client_id' => $client->id,
            'plan_id' => $plan->id,
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 5,
            'document_type' => 'dni',
        ])->assertSessionHasErrors('document_type');

        $this->assertDatabaseCount('affiliations', 0);
    }

    public function test_factory_affiliation_is_coherent_with_client(): void
    {
        $company = Client::factory()->company()->create(['cuit' => '30-71111111-4']);
        $affiliation = Affiliation::factory()->create(['client_id' => $company->id, 'status' => AffiliationStatus::Active]);

        $this->assertSame('cuit', $affiliation->fresh()->document_type);
        $this->assertSame('30711111114', $affiliation->fresh()->affiliation_number);
    }

    public function test_affiliation_endpoint_creates_with_synced_document(): void
    {
        $this->actingAs($this->userWith(['affiliations.create']));

        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => null]);
        $plan = $this->makePlan();

        $this->post(route('affiliations.store'), [
            'client_id' => $client->id,
            'plan_id' => $plan->id,
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 5,
            'document_type' => 'dni',
        ])->assertRedirect();

        $this->assertDatabaseHas('affiliations', [
            'client_id' => $client->id,
            'document_type' => 'dni',
            'affiliation_number' => '20123456',
        ]);
    }
}
