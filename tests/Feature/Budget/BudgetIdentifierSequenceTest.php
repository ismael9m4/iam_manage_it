<?php

namespace Tests\Feature\Budget;

use App\Models\DocumentSequence;
use App\Models\Service;
use App\Models\User;

class BudgetIdentifierSequenceTest extends BudgetTestCase
{
    private function allowedUser(): User
    {
        return $this->userWith(['budgets.view', 'budgets.create']);
    }

    public function test_identifier_sequence_advances_atomically_per_budget(): void
    {
        $first = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload());
        $this->assertSame('PRE-0000001', $first->number);

        $seq = DocumentSequence::where('prefix', 'PRE')->first();
        $this->assertNotNull($seq);
        $this->assertEquals(2, $seq->next_number);
    }

    public function test_identifiers_are_unique_and_never_reused(): void
    {
        $a = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload());
        $b = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload());
        $c = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload());

        $this->assertEquals(3, count([$a->number, $b->number, $c->number]));
        $this->assertSame(['PRE-0000001', 'PRE-0000002', 'PRE-0000003'], [$a->number, $b->number, $c->number]);
    }

    public function test_conversion_assigns_os_number(): void
    {
        $user = $this->userWith(['budgets.view', 'budgets.convert']);
        $budget = $this->approvedBudget();

        $this->actingAs($user)->post(route('budgets.convert', $budget))->assertRedirect();

        $budget->refresh();
        $service = Service::find($budget->converted_service_id);
        $this->assertSame('OS-0000001', $service->number);

        $osSeq = DocumentSequence::where('prefix', 'OS')->first();
        $this->assertEquals(2, $osSeq->next_number);
    }

    public function test_ulid_identifier_present_on_budget(): void
    {
        $budget = $this->createBudgetViaHttp($this->allowedUser(), $this->budgetPayload());

        $this->assertNotNull($budget->ulid);
        $this->assertSame(26, strlen($budget->ulid));
    }
}
