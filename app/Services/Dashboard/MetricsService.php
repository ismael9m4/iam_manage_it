<?php

namespace App\Services\Dashboard;

use App\Enums\FinancialMovementType;
use App\Enums\ServiceStatus;
use App\Models\Budget;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Models\Guarantee;
use App\Models\LaboratoryEntry;
use App\Models\Service;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Métricas del Dashboard (#31/#87).
 * Cada métrica opera SOLO con agregados SQL portables (SQLite/PostgreSQL) para no
 * cargar registros en memoria. La autorización (qué métricas ve cada usuario) la
 * decide el controlador según permisos de módulo ({module}.view).
 */
class MetricsService
{
    /**
     * Servicios abiertos (todo estado no terminal, STATE-MACHINES.md Service).
     */
    public function servicesOpen(): int
    {
        return Service::query()
            ->whereNotIn('status', [
                ServiceStatus::Finished->value,
                ServiceStatus::Cancelled->value,
            ])
            ->count();
    }

    /**
     * Servicios en curso (atención activa).
     */
    public function servicesInProgress(): int
    {
        return Service::query()
            ->where('status', ServiceStatus::InProgress->value)
            ->count();
    }

    /**
     * Clientes contractualmente activos (status, no financial_status: dimensión separada D022).
     */
    public function activeClients(): int
    {
        return Client::query()
            ->where('status', 'active')
            ->count();
    }

    /**
     * Cargos pendientes (pendiente o parcial, D014) y monto neto pendiente de cobro.
     * El monto pendiente = amount − Σ allocations activas del cargo (nunca negativo).
     *
     * @return array{count: int, amount: float}
     */
    public function pendingCharges(): array
    {
        $paidSub = DB::table('payment_allocations as pa')
            ->selectRaw('pa.charge_movement_id, SUM(pa.amount) AS paid')
            ->whereNull('pa.reverses_allocation_id')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('payment_allocations as r')
                    ->whereColumn('r.reverses_allocation_id', 'pa.id');
            })
            ->groupBy('pa.charge_movement_id');

        $row = DB::table('financial_movements as c')
            ->leftJoinSub($paidSub, 'p', 'p.charge_movement_id', '=', 'c.id')
            ->where('c.type', 'charge')
            ->whereIn('c.charge_status', ['pending', 'partial'])
            ->selectRaw(
                'COUNT(*) AS total, COALESCE(SUM(c.amount - COALESCE(p.paid, 0)), 0) AS pending'
            )
            ->first();

        return [
            'count' => (int) $row->total,
            'amount' => (float) $row->pending,
        ];
    }

    /**
     * Presupuestos por resolver (enviados o aprobados sin convertir).
     */
    public function budgetsPending(): int
    {
        return Budget::query()
            ->whereIn('status', ['sent', 'approved'])
            ->count();
    }

    /**
     * Garantías activas próximas a vencer (dentro de 30 días, D021: derivado por fecha).
     */
    public function guaranteesExpiring(int $withinDays = 30): int
    {
        return Guarantee::query()
            ->where('status', 'active')
            ->where('end_date', '>=', today())
            ->where('end_date', '<=', today()->addDays($withinDays))
            ->count();
    }

    /**
     * Ingresos de laboratorio abiertos.
     */
    public function laboratoryOpen(): int
    {
        return LaboratoryEntry::query()
            ->where('status', 'open')
            ->count();
    }

    /**
     * Panel financiero del período (#87). `range` = [start, end] (Carbon, inclusive).
     * - cobrado: dinero efectivamente recibido (payment/credit, signo invertido).
     * - cargado: facturado en el período (charge/debit).
     * - deudaPendiente / cargosPendientes: histórico (pendiente de cobro total).
     * - saldoNeto: SUM(amount) global (positivo = deuda neta a favor de la organización).
     *
     * @param  array{start: Carbon, end: Carbon}  $range
     * @return array{
     *   from: Carbon, to: Carbon,
     *   cobrado: float, cargado: float,
     *   cargosPendientes: int, deudaPendiente: float, saldoNeto: float
     * }
     */
    public function financial(array $range): array
    {
        $start = $range['start']->copy()->startOfDay();
        $end = $range['end']->copy()->endOfDay();

        $period = FinancialMovement::query()
            ->whereBetween('occurred_at', [$start, $end])
            ->selectRaw(
                'SUM(CASE WHEN type IN (?, ?) THEN -amount ELSE 0 END) AS received,
                 SUM(CASE WHEN type IN (?, ?) THEN amount ELSE 0 END) AS billed',
                [
                    FinancialMovementType::Payment->value,
                    FinancialMovementType::Credit->value,
                    FinancialMovementType::Charge->value,
                    FinancialMovementType::Debit->value,
                ]
            )
            ->first();

        $pending = $this->pendingCharges();

        return [
            'from' => $start,
            'to' => $end,
            'cobrado' => (float) $period->received,
            'cargado' => (float) $period->billed,
            'cargosPendientes' => $pending['count'],
            'deudaPendiente' => $pending['amount'],
            'saldoNeto' => (float) FinancialMovement::query()->sum('amount'),
        ];
    }
}
