<?php

namespace App\Services\Finance;

use App\Enums\RefundStatus;
use App\Models\Client;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Posición financiera del cliente (D013). Única implementación de la fórmula de saldo.
 * - saldo = SUM(financial_movements.amount)
 * - deuda real = MAX(saldo, 0)
 * - crédito disponible = |MIN(saldo, 0)| − Σ(reintegros aprobados no ejecutados)
 */
class BalanceService
{
    /**
     * Saldo actual del cliente (SUM de movimientos, D013).
     */
    public function saldo(Client $client): float
    {
        return (float) $client->financialMovements()->sum('amount');
    }

    /**
     * Deuda real (D013): nunca negativa; 0 si hay saldo a favor.
     */
    public function deudaReal(Client $client): float
    {
        return max(0.0, $this->saldo($client));
    }

    /**
     * Crédito disponible (D013): saldo a favor menos reintegros aprobados no ejecutados.
     */
    public function creditoDisponible(Client $client): float
    {
        $saldo = $this->saldo($client);
        $inFavor = abs(min(0.0, $saldo));

        if ($inFavor <= 0) {
            return 0.0;
        }

        // Reintegros aprobados (no ejecutados) comprometen crédito.
        $pendingRefunds = (float) $client->refunds()
            ->where('status', RefundStatus::Approved->value)
            ->sum('amount');

        return max(0.0, $inFavor - $pendingRefunds);
    }

    /**
     * Resumen financiero completo del cliente (para UI y tests de integración).
     */
    public function summary(Client $client): array
    {
        return [
            'saldo' => $this->saldo($client),
            'deudaReal' => $this->deudaReal($client),
            'creditoDisponible' => $this->creditoDisponible($client),
        ];
    }

    /**
     * Reconstruye el saldo recorriendo los movimientos por (client_id, occurred_at, id).
     * El cache de clients.financial_status se recalcula con FinancialStateEngine::recompute().
     */
    public function reconstruct(Client $client): float
    {
        return (float) $client->financialMovements()
            ->orderBy('occurred_at')->orderBy('id')
            ->sum('amount');
    }

    /**
     * Cuenta corriente paginada con saldo acumulado (running balance) por fila (UX.md, §27).
     * Usa window function SUM OVER (portable: SQLite y PostgreSQL) para no cargar todo en memoria.
     *
     * @return LengthAwarePaginator<int, object>
     */
    public function statement(Client $client, ?string $direction = null, int $perPage = 25): LengthAwarePaginator
    {
        $query = DB::table('financial_movements')
            ->where('client_id', $client->id);

        if ($direction === 'in') {
            $query->where('amount', '>', 0);
        } elseif ($direction === 'out') {
            $query->where('amount', '<', 0);
        }

        $query
            ->select([
                'financial_movements.*',
                DB::raw('SUM(financial_movements.amount) OVER (ORDER BY financial_movements.occurred_at, financial_movements.id) AS running_balance'),
            ])
            ->orderBy('occurred_at')
            ->orderBy('id');

        $page = LengthAwarePaginator::resolveCurrentPage();
        $baseQuery = DB::table('financial_movements')->where('client_id', $client->id);
        if ($direction === 'in') {
            $baseQuery->where('amount', '>', 0);
        } elseif ($direction === 'out') {
            $baseQuery->where('amount', '<', 0);
        }
        $total = $baseQuery->count();

        $items = $query->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->map(function ($row) {
                $row->running_balance = (float) $row->running_balance;

                return $row;
            });

        return new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'query' => request()->query(),
        ]);
    }
}
