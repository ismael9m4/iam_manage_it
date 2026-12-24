<?php

namespace Tests\Feature\SparePart;

use App\Models\Module;
use App\Models\User;

class SparePartRbacIdorTest extends SparePartTestCase
{
    private function viewer(): User
    {
        return $this->userWith(['spare_parts.view']);
    }

    public function test_module_disabled_blocks_all_spare_part_routes(): void
    {
        Module::where('key', 'spare_parts')->update(['enabled' => false]);

        $this->actingAs($this->viewer())
            ->get(route('spare_parts.index'))
            ->assertForbidden();
    }

    public function test_index_requires_spare_parts_view_permission(): void
    {
        $user = $this->userWith([]);

        $this->actingAs($user)->get(route('spare_parts.index'))->assertForbidden();
    }

    public function test_create_requires_spare_parts_create_permission(): void
    {
        $viewer = $this->viewer();

        $this->actingAs($viewer)->get(route('spare_parts.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('spare_parts.store'), $this->sparePartPayload())->assertForbidden();
    }

    public function test_show_404s_on_missing_id(): void
    {
        $this->actingAs($this->viewer())
            ->get(route('spare_parts.show', ['spare_part' => 999999]))
            ->assertNotFound();
    }

    public function test_budget_snapshot_survives_spare_part_lookup_by_id(): void
    {
        $user = $this->userWith(['budgets.view', 'budgets.create']);
        $part = $this->sparePart(1500);
        $budget = null;

        // crear presupuesto con repuesto
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'client_id' => $this->client()->id,
            'items' => [
                ['kind' => 'spare_part', 'spare_part_id' => $part->id, 'description' => '', 'quantity' => 1, 'unit_price' => $part->price, 'discount_pct' => 0],
            ],
        ]));

        $this->assertEquals(1, $budget->items()->count());
        $this->assertDatabaseHas('budget_items', [
            'budget_id' => $budget->id,
            'spare_part_id' => $part->id,
        ]);
    }

    public function test_viewer_sees_show_page(): void
    {
        $part = $this->sparePart();

        $this->actingAs($this->viewer())
            ->get(route('spare_parts.show', $part))
            ->assertOk()
            ->assertSee($part->code);
    }
}
