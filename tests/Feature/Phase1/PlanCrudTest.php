<?php

namespace Tests\Feature\Phase1;

use App\Models\Affiliation;
use App\Models\Client;
use App\Models\EquipmentType;
use App\Models\Plan;

class PlanCrudTest extends Phase1TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['affiliations']);
    }

    public function test_index_lists_plans(): void
    {
        $this->actingAs($this->userWith(['affiliations.view']));

        Plan::factory()->create(['name' => 'Plan Alpha']);

        $this->get(route('affiliations.plans.index'))->assertOk()->assertSee('Plan Alpha');
    }

    public function test_store_creates_plan_with_items(): void
    {
        $this->actingAs($this->userWith(['affiliations.view', 'affiliations.create']));

        $type = EquipmentType::factory()->create();
        $type2 = EquipmentType::factory()->create();

        $response = $this->post(route('affiliations.plans.store'), [
            'name' => 'Plan Completo',
            'monthly_price' => 50000,
            'items' => [
                ['equipment_type_id' => $type->id, 'quantity' => 10],
                ['equipment_type_id' => $type2->id, 'quantity' => 3],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('plans', ['name' => 'Plan Completo', 'monthly_price' => 50000]);

        $plan = Plan::where('name', 'Plan Completo')->first();
        $this->assertCount(2, $plan->items);
    }

    public function test_store_requires_unique_name(): void
    {
        $this->actingAs($this->userWith(['affiliations.create']));

        Plan::factory()->create(['name' => 'Duplicado']);

        $this->post(route('affiliations.plans.store'), ['name' => 'Duplicado', 'monthly_price' => 100])
            ->assertSessionHasErrors('name');
    }

    public function test_update_modifies_plan_and_syncs_items(): void
    {
        $this->actingAs($this->userWith(['affiliations.view', 'affiliations.update']));

        $plan = Plan::factory()->create();
        $oldType = EquipmentType::factory()->create();
        $newType = EquipmentType::factory()->create();
        $plan->items()->create(['equipment_type_id' => $oldType->id, 'quantity' => 5]);

        $this->put(route('affiliations.plans.update', $plan), [
            'name' => 'Plan Editado',
            'monthly_price' => 60000,
            'items' => [
                ['equipment_type_id' => $newType->id, 'quantity' => 7],
            ],
        ])->assertRedirect();

        $plan->refresh();
        $this->assertSame('Plan Editado', $plan->name);
        $plan->load('items');
        $this->assertCount(1, $plan->items);
        $this->assertSame(7, $plan->items->first()->quantity);
    }

    public function test_plan_with_affiliations_cannot_be_deleted(): void
    {
        $this->actingAs($this->userWith(['affiliations.view', 'affiliations.delete']));

        $plan = Plan::factory()->create();
        $client = Client::factory()->create();
        Affiliation::factory()->create(['plan_id' => $plan->id, 'client_id' => $client->id]);

        $this->delete(route('affiliations.plans.destroy', $plan))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('plans', ['id' => $plan->id]);
    }

    public function test_index_guest_is_redirected(): void
    {
        $this->get(route('affiliations.plans.index'))->assertRedirect(route('login'));
    }
}
