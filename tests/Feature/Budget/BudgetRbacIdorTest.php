<?php

namespace Tests\Feature\Budget;

use App\Models\Module;
use App\Models\User;
use Illuminate\Support\Str;

class BudgetRbacIdorTest extends BudgetTestCase
{
    private function viewer(): User
    {
        return $this->userWith(['budgets.view']);
    }

    public function test_module_disabled_blocks_all_budget_routes(): void
    {
        Module::where('key', 'budgets')->update(['enabled' => false]);

        $this->actingAs($this->viewer())
            ->get(route('budgets.index'))
            ->assertForbidden();
    }

    public function test_index_requires_budgets_view_permission(): void
    {
        $user = $this->userWith([]);

        $this->actingAs($user)->get(route('budgets.index'))->assertForbidden();
    }

    public function test_create_requires_budgets_create_permission(): void
    {
        $user = $this->userWith(['budgets.view']);

        $this->actingAs($user)->get(route('budgets.create'))->assertForbidden();
        $this->actingAs($user)->post(route('budgets.store'), $this->budgetPayload())->assertForbidden();
    }

    public function test_show_route_binds_by_ulid_and_404s_on_foreign_or_invalid_keys(): void
    {
        $budget = $this->budget();

        // URL válida funciona.
        $this->actingAs($this->viewer())
            ->get(route('budgets.show', $budget))
            ->assertOk();

        // Ulid inexistente -> 404.
        $this->actingAs($this->viewer())
            ->get(route('budgets.show', ['budget' => Str::ulid()->toString()]))
            ->assertNotFound();

        // Clave numérica (intento de enumeración de IDs) -> 404.
        $this->actingAs($this->viewer())
            ->get(route('budgets.show', ['budget' => 12345]))
            ->assertNotFound();
    }

    public function test_destroy_requires_budgets_delete_permission(): void
    {
        $user = $this->viewer();
        $budget = $this->budget();

        $this->actingAs($user)->delete(route('budgets.destroy', $budget))->assertForbidden();
        $this->assertDatabaseHas('budgets', ['id' => $budget->id]);
    }

    public function test_state_actions_require_exact_permissions(): void
    {
        $viewer = $this->viewer();
        $draft = $this->budget();
        $sent = $this->sentBudget();

        $this->actingAs($viewer)->post(route('budgets.send', $draft))->assertForbidden();
        $this->actingAs($viewer)->post(route('budgets.approve', $sent))->assertForbidden();
        $this->actingAs($viewer)->post(route('budgets.reject', $sent))->assertForbidden();

        $convertUser = $this->userWith(['budgets.view', 'budgets.convert']);
        $this->actingAs($convertUser)->post(route('budgets.approve', $sent))->assertForbidden();
        $this->actingAs($convertUser)->post(route('budgets.convert', $this->approvedBudget()))->assertRedirect();
    }
}
