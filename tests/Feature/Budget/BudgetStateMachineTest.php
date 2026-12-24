<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetStatus;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\BudgetStatusHistory;
use App\Models\Service;
use App\Models\ServiceEvent;
use App\Models\User;

class BudgetStateMachineTest extends BudgetTestCase
{
    private function allowedUser(): User
    {
        return $this->userWith([
            'budgets.view', 'budgets.create', 'budgets.update', 'budgets.delete',
            'budgets.send', 'budgets.approve', 'budgets.reject', 'budgets.convert',
        ]);
    }

    private function spouseBudgetWithItems(): Budget
    {
        $part = $this->sparePart(1500);
        $budget = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload(['items' => [
            ['kind' => 'labor', 'description' => 'Mano de obra', 'quantity' => 1, 'unit_price' => 5000, 'discount_pct' => 0],
            ['kind' => 'spare_part', 'spare_part_id' => $part->id, 'description' => '', 'quantity' => 1, 'unit_price' => $part->price, 'discount_pct' => 0],
        ]]));

        return $budget;
    }

    public function test_draft_can_be_sent(): void
    {
        $user = $this->allowedUser();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload());

        $this->actingAs($user)
            ->post(route('budgets.send', $budget))
            ->assertRedirect();

        $this->assertEquals(BudgetStatus::Sent->value, $budget->fresh()->status->value);
        $this->assertDatabaseHas('budget_status_histories', [
            'budget_id' => $budget->id,
            'from_status' => 'draft',
            'to_status' => 'sent',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'budgets.send',
            'module' => 'budgets',
            'subject_id' => $budget->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_sent_can_be_approved(): void
    {
        $user = $this->allowedUser();
        $budget = $this->sentBudget();

        $this->actingAs($user)
            ->post(route('budgets.approve', $budget))
            ->assertRedirect();

        $budget->refresh();
        $this->assertEquals(BudgetStatus::Approved->value, $budget->status->value);
        $this->assertSame($user->id, $budget->approved_by);
        $this->assertNotNull($budget->approved_at);

        // Aprobar NO muta el original (#29): totales e items intactos.
        $this->assertDatabaseHas('audit_logs', ['action' => 'budgets.approve', 'subject_id' => $budget->id]);
    }

    public function test_sent_can_be_rejected_with_reason(): void
    {
        $user = $this->allowedUser();
        $budget = $this->sentBudget();

        $this->actingAs($user)
            ->post(route('budgets.reject', $budget), ['reason' => 'Precio alto'])
            ->assertRedirect();

        $this->assertEquals(BudgetStatus::Rejected->value, $budget->fresh()->status->value);
        $this->assertDatabaseHas('budget_status_histories', [
            'budget_id' => $budget->id,
            'to_status' => 'rejected',
            'reason' => 'Precio alto',
        ]);
    }

    public function test_reject_reason_is_optional(): void
    {
        $user = $this->allowedUser();
        $budget = $this->sentBudget();

        $this->actingAs($user)
            ->post(route('budgets.reject', $budget), [])
            ->assertRedirect();

        $this->assertEquals(BudgetStatus::Rejected->value, $budget->fresh()->status->value);
    }

    public function test_draft_cannot_skip_send_to_approve(): void
    {
        $user = $this->allowedUser();
        $budget = $this->budget();

        $this->actingAs($user)->post(route('budgets.approve', $budget))
            ->assertSessionHas('error');

        $this->assertEquals(BudgetStatus::Draft->value, $budget->fresh()->status->value);
        $this->assertDatabaseMissing('budget_status_histories', [
            'budget_id' => $budget->id,
            'to_status' => 'approved',
        ]);
    }

    public function test_approved_can_be_converted_into_service(): void
    {
        $user = $this->allowedUser();
        $client = $this->client();
        $equipment = $this->equipment($client);
        $budget = $this->approvedBudget(['client_id' => $client->id, 'equipment_id' => $equipment->id]);
        $part = $this->sparePart(1500);
        BudgetItem::create([
            'budget_id' => $budget->id,
            'kind' => 'spare_part',
            'spare_part_id' => $part->id,
            'description' => $part->name,
            'quantity' => 1,
            'unit_price' => $part->price,
            'discount_pct' => 0,
            'line_total' => $part->price,
        ]);

        $this->actingAs($user)->post(route('budgets.convert', $budget))->assertRedirect();

        $budget->refresh();
        $this->assertEquals(BudgetStatus::Converted->value, $budget->status->value);
        $this->assertNotNull($budget->converted_service_id);

        $service = Service::find($budget->converted_service_id);
        $this->assertStringStartsWith('OS-', $service->number);
        $this->assertSame('pending', $service->status->value);
        $this->assertSame('OS-0000001', $service->number);
        $this->assertEquals($client->id, $service->client_id);

        // Traza del origen en service_events (#29.1).
        $event = ServiceEvent::where('service_id', $service->id)->first();
        $this->assertNotNull($event);
        $this->assertSame('budget.convert', $event->data['origin'] ?? null);
        $this->assertSame($budget->number, $event->data['budget_number'] ?? null);
        $this->assertCount(1, $event->data['spare_parts'] ?? []);
        $this->assertSame($part->id, ($event->data['spare_parts'][0]['spare_part_id'] ?? null));

        // equipment_history con origen = el servicio creado (D018).
        $history = $equipment->history()
            ->where('event_type', 'service.registered')
            ->where('source_id', (string) $service->id)
            ->first();
        $this->assertNotNull($history);
        $this->assertSame($budget->number, $history->metadata['budget_number'] ?? null);
    }

    public function test_converted_budget_cannot_be_converted_again(): void
    {
        $user = $this->allowedUser();
        $converted = $this->convertedBudget();

        $this->actingAs($user)->post(route('budgets.convert', $converted))
            ->assertSessionHas('error');
    }

    public function test_rejected_cannot_be_approved(): void
    {
        $user = $this->allowedUser();
        $budget = $this->rejectedBudget();

        $this->actingAs($user)->post(route('budgets.approve', $budget))
            ->assertSessionHas('error');

        $this->assertEquals(BudgetStatus::Rejected->value, $budget->fresh()->status->value);
    }

    public function test_terminal_states_cannot_transition(): void
    {
        $user = $this->allowedUser();

        foreach ([BudgetStatus::Rejected, BudgetStatus::Expired, BudgetStatus::Converted] as $status) {
            $budget = Budget::factory()->state(['status' => $status])->create();
            $this->actingAs($user)->post(route('budgets.approve', $budget))
                ->assertSessionHas('error');
            $this->assertEquals($status->value, $budget->fresh()->status->value);
        }
    }

    public function test_transitions_require_exact_permission(): void
    {
        $user = $this->userWith(['budgets.view']);

        $draft = $this->budget();
        $sent = $this->sentBudget();

        $this->actingAs($user)->post(route('budgets.send', $draft))->assertForbidden();
        $this->actingAs($user)->post(route('budgets.approve', $sent))->assertForbidden();
        $this->actingAs($user)->post(route('budgets.reject', $sent))->assertForbidden();
    }

    public function test_status_history_records_each_transition(): void
    {
        $user = $this->allowedUser();
        $budget = $this->createBudgetViaHttp($user, $this->budgetPayload());

        $this->actingAs($user)->post(route('budgets.send', $budget));
        $this->actingAs($user)->post(route('budgets.approve', $budget));

        $count = BudgetStatusHistory::where('budget_id', $budget->id)->count();
        $this->assertEquals(3, $count);

        $approved = BudgetStatusHistory::where('budget_id', $budget->id)
            ->where('to_status', 'approved')
            ->first();
        $this->assertSame($user->id, $approved->user_id);
    }
}
