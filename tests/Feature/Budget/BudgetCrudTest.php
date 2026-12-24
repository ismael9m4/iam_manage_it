<?php

namespace Tests\Feature\Budget;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\BudgetStatusHistory;
use App\Models\User;
use App\Services\BudgetService;

class BudgetCrudTest extends BudgetTestCase
{
    private function allowedUser(): User
    {
        return $this->userWith([
            'budgets.view', 'budgets.create', 'budgets.update',
            'budgets.delete', 'budgets.send', 'budgets.approve', 'budgets.reject', 'budgets.convert',
        ]);
    }

    public function test_create_budget_assings_sequential_pre_number(): void
    {
        $first = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload());
        $second = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload());

        $this->assertStringStartsWith('PRE-', $first->number);
        $this->assertSame('PRE-0000001', $first->number);
        $this->assertSame('PRE-0000002', $second->number);
    }

    public function test_create_budget_computes_snapshot_totals(): void
    {
        $budget = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload());

        // line_total: 2×5000 = 10000 (labor, sin descuento); 1×1500×(1-0.10) = 1350 (repuesto).
        // Reemplazamos el item del payload para fijar el descuento del repuesto.
        $data = $this->budgetPayload();
        $partId = $this->sparePart(1500)->id;
        $data['items'] = [
            ['kind' => 'labor', 'description' => 'Mano de obra', 'quantity' => 2, 'unit_price' => 5000, 'discount_pct' => 0],
            ['kind' => 'spare_part', 'spare_part_id' => $partId, 'description' => '', 'quantity' => 1, 'unit_price' => 1500, 'discount_pct' => 10],
        ];
        $budget = $this->createBudgetViaHttp($this->allowedUser(), $data);

        $subtotal = 10000 + 1350; // 11350
        $discount = 0;
        $tax = round((11350 - 0) * 21 / 100, 2); // 2383.50
        $total = round($subtotal + $tax, 2);

        $this->assertEquals($subtotal, (float) $budget->subtotal);
        $this->assertEquals($tax, (float) $budget->tax_amount);
        $this->assertEquals($total, (float) $budget->total);
        $this->assertEquals('ARS', $budget->currency);
    }

    public function test_create_budget_snapshot_description_from_spare_part(): void
    {
        $part = $this->sparePart(1500);
        $data = $this->budgetPayload(['items' => [
            ['kind' => 'spare_part', 'spare_part_id' => $part->id, 'description' => '', 'quantity' => 1, 'unit_price' => $part->price, 'discount_pct' => 0],
        ]]);
        $budget = $this->createBudgetViaHttp($this->allowedUser(), $data);

        $item = $budget->items()->first();
        $this->assertSame($part->name, $item->description);
        $this->assertEquals((float) $part->price, (float) $item->unit_price);
    }

    public function test_create_budget_requires_items(): void
    {
        $data = $this->budgetPayload();
        unset($data['items']);

        $this->actingAs($this->allowedUser())
            ->post(route('budgets.store'), $data)
            ->assertSessionHasErrors('items');
    }

    public function test_create_budget_rejects_unknown_item_kind(): void
    {
        $data = $this->budgetPayload();
        $data['items'][0]['kind'] = 'extraño';

        $this->actingAs($this->allowedUser())
            ->post(route('budgets.store'), $data)
            ->assertSessionHasErrors('items.0.kind');
    }

    public function test_update_budget_in_draft_recalculates_totals(): void
    {
        $user = $this->allowedUser();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload());
        $oldTotal = $budget->total;

        $this->actingAs($user)
            ->put(route('budgets.update', $budget), $this->budgetPayload([
                'discount_total' => 1000,
                'notes' => 'Con descuento',
            ]))
            ->assertRedirect(route('budgets.show', $budget));

        $budget->refresh();
        $this->assertNotEquals((float) $oldTotal, (float) $budget->total);
        $this->assertSame('Con descuento', $budget->notes);
        $this->assertEquals(1000, (float) $budget->discount_total);
    }

    public function test_update_budget_not_allowed_once_sent(): void
    {
        $user = $this->allowedUser();
        $budget = $this->sentBudget();

        $this->actingAs($user)
            ->put(route('budgets.update', $budget), $this->budgetPayload(['notes' => 'intento']))
            ->assertForbidden();
    }

    public function test_destroy_budget_only_allowed_in_draft(): void
    {
        $user = $this->allowedUser();
        $draft = $this->createBudgetViaHttp($user, $this->budgetPayload());

        $this->actingAs($user)
            ->delete(route('budgets.destroy', $draft))
            ->assertRedirect(route('budgets.index'));
        $this->assertDatabaseMissing('budgets', ['id' => $draft->id]);
        $this->assertDatabaseMissing('budget_items', ['budget_id' => $draft->id]);

        $sent = $this->sentBudget();
        $this->actingAs($user)
            ->delete(route('budgets.destroy', $sent))
            ->assertForbidden();
    }

    public function test_create_budget_audited(): void
    {
        $user = $this->allowedUser();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'budgets.create',
            'module' => 'budgets',
            'subject_type' => Budget::class,
            'subject_id' => $budget->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_status_history_is_append_only(): void
    {
        $this->expectException(\LogicException::class);

        $history = BudgetStatusHistory::create([
            'budget_id' => $this->budget()->id,
            'from_status' => 'draft',
            'to_status' => 'sent',
        ]);
        $history->update(['reason' => 'tampered']);
    }

    public function test_items_are_immutable_once_budget_sent_at_model_level(): void
    {
        $budget = $this->sentBudget();
        $item = BudgetItem::create([
            'budget_id' => $budget->id,
            'kind' => 'labor',
            'description' => 'Línea',
            'quantity' => 1,
            'unit_price' => 10,
            'discount_pct' => 0,
            'line_total' => 10,
        ]);

        $this->expectException(\LogicException::class);
        $item->update(['description' => 'modificado']);
    }

    public function test_discounted_budget_rejects_discount_greater_than_subtotal(): void
    {
        $data = $this->budgetPayload(['discount_total' => 999999]);

        $this->actingAs($this->allowedUser())
            ->post(route('budgets.store'), $data)
            ->assertSessionHas('error');
    }

    public function test_budget_requires_equipment_owned_by_client(): void
    {
        $otherClient = $this->client();
        $foreign = $this->equipment($otherClient);

        $data = $this->budgetPayload(['equipment_id' => $foreign->id]);

        $this->actingAs($this->allowedUser())
            ->post(route('budgets.store'), $data)
            ->assertSessionHas('error');
    }

    public function test_budget_accepts_equipment_of_same_client(): void
    {
        $client = $this->client();
        $equipment = $this->equipment($client);

        $budget = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload([
            'client_id' => $client->id,
            'equipment_id' => $equipment->id,
        ]));

        $this->assertEquals($equipment->id, $budget->equipment_id);
    }

    public function test_service_layer_rejects_empty_items(): void
    {
        $this->expectException(\LogicException::class);

        app(BudgetService::class)->create([
            'client_id' => $this->client()->id,
            'discount_total' => 0,
            'tax_rate' => null,
        ], [], null);
    }
}
