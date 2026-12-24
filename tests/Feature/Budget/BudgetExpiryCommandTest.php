<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetStatus;
use App\Models\Budget;
use App\Models\BudgetStatusHistory;
use Illuminate\Console\Command;

class BudgetExpiryCommandTest extends BudgetTestCase
{
    public function test_command_expires_only_sent_and_overdue_budgets(): void
    {
        $pastValid = $this->sentBudget(['valid_until' => now()->subDays(2)->toDateString()]);
        $futureValid = $this->sentBudget(['valid_until' => now()->addDays(5)->toDateString()]);
        $noValidity = $this->sentBudget(['valid_until' => null]);
        $draft = $this->budget(['valid_until' => now()->subDays(2)->toDateString()]);

        $this->artisan('budgets:expire')
            ->expectsOutputToContain('Presupuestos expirados: 1.')
            ->assertExitCode(Command::SUCCESS);

        $this->assertEquals(BudgetStatus::Expired->value, $pastValid->fresh()->status->value);
        $this->assertEquals(BudgetStatus::Sent->value, $futureValid->fresh()->status->value);
        $this->assertEquals(BudgetStatus::Sent->value, $noValidity->fresh()->status->value);
        $this->assertEquals(BudgetStatus::Draft->value, $draft->fresh()->status->value);
    }

    public function test_expiry_is_idempotent(): void
    {
        $this->sentBudget(['valid_until' => now()->subDays(2)->toDateString()]);
        $this->sentBudget(['valid_until' => now()->subDays(2)->toDateString()]);

        $this->artisan('budgets:expire')->assertExitCode(Command::SUCCESS);
        $this->artisan('budgets:expire')->assertExitCode(Command::SUCCESS);

        $this->assertEquals(2, Budget::where('status', 'expired')->count());
    }

    public function test_expiry_records_history_with_system_actor_audit(): void
    {
        $budget = $this->sentBudget(['valid_until' => now()->subDay()->toDateString()]);

        $this->artisan('budgets:expire')->assertExitCode(Command::SUCCESS);

        $history = BudgetStatusHistory::where('budget_id', $budget->id)
            ->where('from_status', 'sent')
            ->where('to_status', 'expired')
            ->first();
        $this->assertNotNull($history);
        $this->assertNull($history->user_id);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'budgets.expire',
            'module' => 'budgets',
            'subject_id' => $budget->id,
            'actor_type' => 'system',
        ]);
    }
}
