<?php

namespace Tests\Feature\Budget;

use App\Models\User;

class BudgetViewsRenderTest extends BudgetTestCase
{
    private function viewer(): User
    {
        return $this->userWith(['budgets.view']);
    }

    private function editor(): User
    {
        return $this->userWith(['budgets.view', 'budgets.create', 'budgets.update']);
    }

    public function test_index_renders(): void
    {
        $this->budget();
        $this->actingAs($this->viewer())
            ->get(route('budgets.index'))
            ->assertOk()
            ->assertSee('PRE-');
    }

    public function test_create_renders_for_allowed_user(): void
    {
        $this->actingAs($this->editor())
            ->get(route('budgets.create'))
            ->assertOk()
            ->assertSee('Nuevo presupuesto');
    }

    public function test_show_renders_with_items_and_totals(): void
    {
        $part = $this->sparePart(1500);
        $budget = $this->createBudgetViaHttp(
            $this->userWith(['budgets.view', 'budgets.create']),
            $this->budgetPayload(['items' => [
                ['kind' => 'labor', 'description' => 'Mano de obra', 'quantity' => 2, 'unit_price' => 5000, 'discount_pct' => 0],
                ['kind' => 'spare_part', 'spare_part_id' => $part->id, 'description' => '', 'quantity' => 1, 'unit_price' => $part->price, 'discount_pct' => 0],
            ]]),
        );

        $this->actingAs($this->viewer())
            ->get(route('budgets.show', $budget))
            ->assertOk()
            ->assertSee($budget->number)
            ->assertSee('Mano de obra')
            ->assertSee('Total');
    }

    public function test_edit_renders_for_draft_and_blocks_sent(): void
    {
        $editor = $this->editor();
        $draft = $this->budget();

        $this->actingAs($editor)->get(route('budgets.edit', $draft))
            ->assertOk()
            ->assertSee('Guardar cambios');

        $sent = $this->sentBudget();
        $this->actingAs($editor)->get(route('budgets.edit', $sent))
            ->assertRedirect(route('budgets.show', $sent))
            ->assertSessionHas('error');
    }

    public function test_index_hides_create_button_without_permission(): void
    {
        $viewer = $this->viewer();

        $response = $this->actingAs($viewer)->get(route('budgets.index'));
        $response->assertOk();
        $this->assertStringNotContainsString('+ Nuevo presupuesto', $response->getContent());
    }
}
