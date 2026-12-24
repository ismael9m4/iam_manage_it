<?php

namespace Tests\Feature\Budget;

use App\Models\Budget;
use App\Models\User;

/**
 * POST-F9 A.2/B.4: los items del presupuesto son genéricos y N cantidad de filas.
 *
 * Verifica el contrato de servidor que sostiene el "agregar/quitar ítems" del formulario:
 *  - se puede crear con cualquier cantidad de líneas genéricas (N);
 *  - editar REEMPLAZA el set completo (quitar ítems funciona y recalcula el total);
 *  - nunca se puede dejar el presupuesto sin items (min:1);
 *  - la UI expone las operaciones de alta/baja de fila.
 */
class BudgetItemsDynamicTest extends BudgetTestCase
{
    private function user(): User
    {
        return $this->userWith(['budgets.view', 'budgets.create', 'budgets.update']);
    }

    /** @return array<int, array<string, mixed>> */
    private function line(string $description, int $quantity, int $unitPrice, string $kind = 'labor'): array
    {
        return [
            'kind' => $kind,
            'description' => $description,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_pct' => 0,
        ];
    }

    public function test_budget_can_be_created_with_an_arbitrary_number_of_generic_items(): void
    {
        $user = $this->user();

        $items = [
            $this->line('ITEM-1', 1, 1000, 'product'),
            $this->line('ITEM-2', 2, 2500, 'service'),
            $this->line('ITEM-3', 3, 100, 'labor'),
            $this->line('ITEM-4', 4, 50, 'service'),
            $this->line('ITEM-5', 5, 10, 'product'),
        ];

        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload(['items' => $items]));

        $this->assertCount(5, $budget->fresh('items')->items);
        $this->assertSame(
            ['ITEM-1', 'ITEM-2', 'ITEM-3', 'ITEM-4', 'ITEM-5'],
            $budget->fresh('items')->items->pluck('description')->all()
        );
        $this->assertSame(1000 + 5000 + 300 + 200 + 50, (int) $budget->fresh()->subtotal);
    }

    public function test_editing_replaces_all_items_and_recalculates_the_total(): void
    {
        $user = $this->user();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'items' => [$this->line('A', 1, 1000), $this->line('B', 1, 2000), $this->line('C', 1, 3000)],
        ]));
        $this->assertCount(3, $budget->fresh('items')->items);

        // Se quitan dos filas y se agrega una: el set guardado debe ser el nuevo.
        $this->actingAs($user)->put(route('budgets.update', $budget), $this->budgetPayload([
            'items' => [$this->line('C', 2, 3000)],
        ]))->assertRedirect();

        $fresh = $budget->fresh('items');
        $this->assertCount(1, $fresh->items);
        $this->assertSame('C', $fresh->items->first()->description);
        $this->assertSame(2, (int) $fresh->items->first()->quantity);
        $this->assertSame(6000, (int) $fresh->subtotal);
    }

    public function test_budget_can_never_be_saved_without_items(): void
    {
        $user = $this->user();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload(['items' => [$this->line('A', 1, 1000)]]));

        $this->actingAs($user)
            ->put(route('budgets.update', $budget), $this->budgetPayload(['items' => []]))
            ->assertSessionHasErrors('items');

        $this->assertCount(1, $budget->fresh('items')->items, 'El rechazo no debe alterar los items.');
    }

    public function test_form_exposes_row_add_and_remove_controls(): void
    {
        $user = $this->user();

        $html = $this->actingAs($user)->get(route('budgets.create'))->assertOk()->getContent();

        $this->assertStringContainsString('addRow()', $html, 'Debe existir el alta de filas genéricas.');
        $this->assertStringContainsString('removeRow(index)', $html, 'Debe existir la baja de filas genéricas.');
        // Regresión: el componente Alpine DEBE estar definido en la página. Con
        // @section('scripts') (slot que el layout no renderiza) los botones
        // "agregar/quitar ítem" existían en el HTML pero no hacían nada.
        $this->assertStringContainsString('function budgetForm(config)', $html);
        // Guarda: la baja nunca deja el presupuesto sin items (`items` es required|min:1).
        $this->assertStringContainsString('this.rows.length <= 1', $html);
    }

    public function test_edit_form_preloads_every_saved_item(): void
    {
        $user = $this->user();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload([
            'items' => [$this->line('Guardada-1', 1, 100), $this->line('Guardada-2', 2, 200)],
        ]));

        $html = $this->actingAs($user)->get(route('budgets.edit', $budget))->assertOk()->getContent();

        $this->assertSame(2, Budget::whereKey($budget->getKey())->firstOrFail()->items()->count());
        $this->assertStringContainsString('function budgetForm(config)', $html);
        // El payload Alpine serializa con escapes unicode: se normaliza para comparar.
        $normalized = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', fn (array $m) => mb_chr(hexdec($m[1]), 'UTF-8'), $html);

        $this->assertStringContainsString('Guardada-1', (string) $normalized);
        $this->assertStringContainsString('Guardada-2', (string) $normalized);
    }
}
