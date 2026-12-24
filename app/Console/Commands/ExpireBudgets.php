<?php

namespace App\Console\Commands;

use App\Models\Budget;
use App\Services\BudgetService;
use Illuminate\Console\Command;

/**
 * Expira presupuestos enviados vencidos (sent -> expired, D010). Actor del sistema:
 * la auditoría queda registrada sin usuario. Idempotente: solo toca budgets sent cuyo
 * valid_until ya pasó; el resto se ignora.
 */
class ExpireBudgets extends Command
{
    protected $signature = 'budgets:expire';

    protected $description = 'Expira presupuestos enviados cuyo valid_until ha vencido (idempotente).';

    public function handle(BudgetService $budgets): int
    {
        $affected = 0;

        Budget::query()
            ->where('status', 'sent')
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '<', now()->toDateString())
            ->orderBy('id')
            ->chunkById(100, function ($budgetsRows) use (&$affected, $budgets) {
                foreach ($budgetsRows as $budget) {
                    $budgets->expire($budget);
                    $affected++;
                }
            });

        $this->info("Presupuestos expirados: {$affected}.");

        return self::SUCCESS;
    }
}
