<?php

namespace Tests\Feature\Phase1;

use App\Models\Affiliation;
use App\Models\Client;
use App\Models\EquipmentType;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * POST-F9 #2: cierre de brechas del CRUD de Planes.
 * - El precio/cobertura del plan NUNCA toca el monthly_amount congelado de afiliaciones (D023).
 * - items.*.equipment_type_id válida distinct (antes se aceptaban duplicados).
 * - Borrado bloqueado a nivel modelo (defensa en profundidad) y transaccional en controller.
 */
class PlanCorrectionTest extends Phase1TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['affiliations']);
    }

    public function test_update_plan_price_does_not_touch_affiliation_monthly_amount(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.update']);
        $plan = Plan::factory()->create(['monthly_price' => 50000]);
        $client = Client::factory()->create();
        $affiliation = Affiliation::factory()->create([
            'plan_id' => $plan->id,
            'client_id' => $client->id,
            'monthly_amount' => 50000,
        ]);

        $this->actingAs($user)
            ->put(route('affiliations.plans.update', $plan), [
                'name' => $plan->name,
                'monthly_price' => 90000,
                'items' => [],
            ])
            ->assertRedirect();

        $affiliation->refresh();
        $this->assertSame('50000.00', $affiliation->monthly_amount);

        $plan->refresh();
        $this->assertSame('90000.00', $plan->monthly_price);
    }

    public function test_store_rejects_duplicate_equipment_types(): void
    {
        $this->actingAs($this->userWith(['affiliations.create']));

        $type = EquipmentType::factory()->create();

        $this->post(route('affiliations.plans.store'), [
            'name' => 'Plan con duplicado',
            'monthly_price' => 100,
            'items' => [
                ['equipment_type_id' => $type->id, 'quantity' => 2],
                ['equipment_type_id' => $type->id, 'quantity' => 3],
            ],
        ])->assertSessionHasErrors('items.0.equipment_type_id');
    }

    public function test_model_blocks_delete_when_affiliations_exist(): void
    {
        $plan = Plan::factory()->create();
        Affiliation::factory()->create([
            'plan_id' => $plan->id,
            'client_id' => Client::factory()->create()->id,
        ]);

        $this->expectException(\LogicException::class);
        $plan->delete();
    }

    public function test_controller_delete_without_affiliations_deletes_and_audits(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.delete']);
        $plan = Plan::factory()->create();

        $this->actingAs($user)
            ->delete(route('affiliations.plans.destroy', $plan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'affiliations.plan.deleted',
            'user_id' => $user->id,
        ]);
    }

    public function test_controller_delete_with_affiliations_returns_error(): void
    {
        $user = $this->userWith(['affiliations.view', 'affiliations.delete']);
        $plan = Plan::factory()->create();
        Affiliation::factory()->create([
            'plan_id' => $plan->id,
            'client_id' => Client::factory()->create()->id,
        ]);

        $this->actingAs($user)
            ->delete(route('affiliations.plans.destroy', $plan))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('plans', ['id' => $plan->id]);
    }

    public function test_update_plan_requires_affiliations_update_permission(): void
    {
        $plan = Plan::factory()->create();

        $this->actingAs($this->userWith(['affiliations.view']))
            ->put(route('affiliations.plans.update', $plan), [
                'name' => 'Sin permiso',
                'monthly_price' => 1,
            ])
            ->assertForbidden();
    }
}
