<?php

namespace App\Services\Finance;

use App\Enums\FinancialStatus;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Models\FinancialStateHistory;
use App\Models\Setting;
use App\Models\User;

/**
 * Recálculo del estado financiero cacheado del cliente (D012/D013/D022, #78/#79/#81).
 * - clients.financial_status es CACHE recalculable; nunca fuente de verdad.
 * - NO toca affiliations.status (D022): la morosidad vive en la dimensión financiera.
 * - Cada cambio de estado se registra en financial_state_histories (#81).
 * - Regla V1 documentada en PHASE-2-FINANCE-DESIGN-REVIEW §7; parámetros desde settings.
 */
class FinancialStateEngine
{
    public function recompute(
        Client $client,
        ?string $reason = null,
        ?User $actor = null,
        bool $force = false,
    ): FinancialStatus {
        $saldo = (float) $client->financialMovements()->sum('amount');

        $graceDays = (int) Setting::get('financial.grace_days', 0);
        $minDebt = (float) Setting::get('financial.delinquent_min_debt', 0);

        $hasPending = false;
        $hasPartial = false;
        $hasOverdue = false;
        $overdueExceedsGrace = false;

        $todayStart = now()->startOfDay();

        /** @var FinancialMovement $charge */
        foreach ($client->financialMovements()->where('type', 'charge')->get() as $charge) {
            $used = (float) $charge->allocations()->active()->sum('amount');
            $pending = (float) $charge->amount - $used;

            if ($pending > 0) {
                $hasPending = true;
                if ($used > 0) {
                    $hasPartial = true;
                }
                if ($charge->due_date && $charge->due_date->lt($todayStart)) {
                    $hasOverdue = true;
                    // diffInDays puede devolver signo negativo según la versión de Carbon; usar valor absoluto.
                    $daysLate = abs((int) $todayStart->diffInDays($charge->due_date));
                    if ($daysLate > $graceDays) {
                        $overdueExceedsGrace = true;
                    }
                }
            }
        }

        $newStatus = match (true) {
            $hasOverdue && $overdueExceedsGrace && $saldo >= $minDebt => FinancialStatus::Delinquent,
            $hasOverdue => FinancialStatus::Overdue,
            $saldo < 0 => FinancialStatus::InFavor,
            $hasPartial => FinancialStatus::Partial,
            $hasPending => FinancialStatus::Pending,
            default => FinancialStatus::AlDay,
        };

        $current = $client->financial_status ? FinancialStatus::tryFrom($client->financial_status->value) : null;

        if ($force || $newStatus !== $current) {
            $client->forceFill(['financial_status' => $newStatus->value])->save();
            FinancialStateHistory::create([
                'client_id' => $client->id,
                'from_status' => $current?->value,
                'to_status' => $newStatus->value,
                'reason' => $reason,
                'actor_user' => $actor?->id,
                'created_at' => now(),
            ]);
        }

        return $newStatus;
    }
}
