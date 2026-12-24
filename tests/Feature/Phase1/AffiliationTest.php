<?php

namespace Tests\Feature\Phase1;

use App\Enums\AffiliationStatus;
use App\Models\Affiliation;
use App\Models\Client;
use App\Models\EquipmentType;
use App\Models\Plan;
use App\Services\AffiliationService;

class AffiliationTest extends Phase1TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['affiliations']);
    }

    private function makeClient(): Client
    {
        return Client::factory()->create();
    }

    private function makePlan(float $price): Plan
    {
        return Plan::factory()->create(['monthly_price' => $price]);
    }

    public function test_create_freezes_monthly_amount_from_plan(): void
    {
        $client = $this->makeClient();
        $plan = $this->makePlan(15000);

        $affiliation = app(AffiliationService::class)->create($client, $plan, [
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 1,
        ]);

        $this->assertSame('15000.00', $affiliation->monthly_amount);
        $this->assertSame(AffiliationStatus::Active, $affiliation->status);
    }

    public function test_changing_plan_price_does_not_change_frozen_amount_d023(): void
    {
        $client = $this->makeClient();
        $plan = $this->makePlan(15000);

        $affiliation = app(AffiliationService::class)->create($client, $plan, [
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 1,
        ]);

        // Cambiar el precio del plan NO debe modificar el monto congelado.
        $plan->update(['monthly_price' => 30000]);

        $this->assertSame('15000.00', $affiliation->fresh()->monthly_amount);
        $this->assertSame('30000.00', $plan->fresh()->monthly_price);
    }

    public function test_store_endpoint_creates_affiliation(): void
    {
        $this->actingAs($this->userWith(['affiliations.view', 'affiliations.create']));

        $client = $this->makeClient();
        $plan = $this->makePlan(12000);

        $response = $this->post(route('affiliations.store'), [
            'client_id' => $client->id,
            'plan_id' => $plan->id,
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 5,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('affiliations', ['client_id' => $client->id, 'monthly_amount' => 12000]);
    }

    public function test_active_to_suspended_transition_allowed_and_recorded(): void
    {
        $this->actingAs($this->userWith(['affiliations.view', 'affiliations.update']));

        $client = $this->makeClient();
        $plan = $this->makePlan(10000);
        $affiliation = app(AffiliationService::class)->create($client, $plan, [
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 1,
        ]);

        $response = $this->patch(route('affiliations.status', $affiliation), [
            'to_status' => 'suspended',
            'reason' => 'Falta de pago',
        ]);

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertSame('suspended', $affiliation->fresh()->status->value);
        $this->assertDatabaseHas('affiliation_status_histories', [
            'affiliation_id' => $affiliation->id,
            'from_status' => 'active',
            'to_status' => 'suspended',
            'reason' => 'Falta de pago',
        ]);
    }

    public function test_suspended_to_active_transition_allowed(): void
    {
        $this->actingAs($this->userWith(['affiliations.view', 'affiliations.update']));

        $client = $this->makeClient();
        $plan = $this->makePlan(10000);
        $affiliation = app(AffiliationService::class)->create($client, $plan, [
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 1,
        ]);
        $affiliation->update(['status' => AffiliationStatus::Suspended->value]);

        $this->patch(route('affiliations.status', $affiliation), [
            'to_status' => 'active',
            'reason' => 'Regularizado',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('active', $affiliation->fresh()->status->value);
    }

    public function test_terminal_cancelled_cannot_return_to_active(): void
    {
        $this->actingAs($this->userWith(['affiliations.view', 'affiliations.update']));

        $client = $this->makeClient();
        $plan = $this->makePlan(10000);
        $affiliation = app(AffiliationService::class)->create($client, $plan, [
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 1,
        ]);
        $affiliation->update(['status' => AffiliationStatus::Cancelled->value]);

        $this->patch(route('affiliations.status', $affiliation), [
            'to_status' => 'active',
            'reason' => 'Reactivar',
        ])->assertRedirect()->assertSessionHas('error');

        // El estado permanece terminal: NO se reactiva.
        $this->assertSame('cancelled', $affiliation->fresh()->status->value);
    }

    public function test_invalid_status_value_is_rejected_by_validation(): void
    {
        $this->actingAs($this->userWith(['affiliations.update']));

        $client = $this->makeClient();
        $plan = $this->makePlan(10000);
        $affiliation = app(AffiliationService::class)->create($client, $plan, [
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 1,
        ]);

        $this->patch(route('affiliations.status', $affiliation), ['to_status' => 'morosa'])
            ->assertSessionHasErrors('to_status');
    }

    public function test_coverage_dependency_is_documented_and_computable(): void
    {
        $this->actingAs($this->userWith(['affiliations.view']));

        // Sin inventario (Fase 3) la cobertura aun calcula límites del plan sin equipos.
        $type = EquipmentType::factory()->create(['name' => 'PC']);
        $plan = Plan::factory()->create();
        $plan->items()->create(['equipment_type_id' => $type->id, 'quantity' => 5]);

        $affiliation = Affiliation::factory()->create(['plan_id' => $plan->id]);

        $this->get(route('affiliations.show', $affiliation))
            ->assertOk()
            ->assertSee($type->name);
    }
}
