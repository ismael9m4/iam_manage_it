<?php

namespace App\Http\Controllers;

use App\Enums\ServiceStatus;
use App\Models\FinancialMovement;
use App\Models\Module;
use App\Models\Service;
use App\Services\Dashboard\MetricsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly MetricsService $metrics) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $modules = Module::enabled()->ordered()->get();

        $can = fn (string $permission): bool => $user->hasPermissionTo($permission);

        $cards = [];

        if ($can('services.view')) {
            $cards[] = [
                'label' => 'Servicios abiertos',
                'value' => $this->metrics->servicesOpen(),
                'extra' => "En curso: {$this->metrics->servicesInProgress()}",
                'color' => 'bg-blue-100 text-blue-600',
            ];
        }

        if ($can('clients.view')) {
            $cards[] = [
                'label' => 'Clientes activos',
                'value' => $this->metrics->activeClients(),
                'extra' => 'Contractualmente activos',
                'color' => 'bg-green-100 text-green-600',
            ];
        }

        if ($can('financial.view')) {
            $pending = $this->metrics->pendingCharges();
            $cards[] = [
                'label' => 'Cargos pendientes',
                'value' => $pending['count'],
                'extra' => '$ '.number_format($pending['amount'], 2),
                'color' => 'bg-red-100 text-red-600',
            ];
        }

        if ($can('budgets.view')) {
            $cards[] = [
                'label' => 'Presupuestos por resolver',
                'value' => $this->metrics->budgetsPending(),
                'extra' => 'Enviados / aprobados',
                'color' => 'bg-yellow-100 text-yellow-600',
            ];
        }

        if ($can('guarantees.view')) {
            $cards[] = [
                'label' => 'Garantías por vencer',
                'value' => $this->metrics->guaranteesExpiring(),
                'extra' => 'Próximos 30 días',
                'color' => 'bg-purple-100 text-purple-600',
            ];
        }

        if ($can('laboratory.view')) {
            $cards[] = [
                'label' => 'Laboratorio abierto',
                'value' => $this->metrics->laboratoryOpen(),
                'extra' => 'Ingresos sin egreso',
                'color' => 'bg-indigo-100 text-indigo-600',
            ];
        }

        $range = $this->resolveRange($request);
        $financial = $can('financial.view')
            ? $this->metrics->financial($range)
            : null;

        $recentServices = $can('services.view')
            ? Service::query()
                ->with('client')
                ->whereNotIn('status', [ServiceStatus::Finished->value, ServiceStatus::Cancelled->value])
                ->orderByDesc('requested_at')
                ->limit(6)
                ->get()
            : collect();

        $recentMovements = $can('financial.view')
            ? FinancialMovement::query()
                ->with('client')
                ->orderByDesc('occurred_at')
                ->limit(6)
                ->get()
            : collect();

        return view('dashboard', compact(
            'user',
            'modules',
            'cards',
            'financial',
            'range',
            'recentServices',
            'recentMovements',
        ));
    }

    /**
     * Resuelve el rango del panel financiero. Rango por defecto: mes actual.
     * range=today|week|month|year|custom (con from/to Y-m-d entrada usuario).
     *
     * @return array{start: Carbon, end: Carbon}
     */
    private function resolveRange(Request $request): array
    {
        $preset = $request->query('range', 'month');

        $presets = [
            'today' => [today()->startOfDay(), today()->endOfDay()],
            'week' => [now()->startOfWeek(), now()->endOfWeek()],
            'month' => [now()->startOfMonth(), now()->endOfMonth()],
            'year' => [now()->startOfYear(), now()->endOfYear()],
        ];

        if (isset($presets[$preset])) {
            return [
                'start' => $presets[$preset][0],
                'end' => $presets[$preset][1],
            ];
        }

        if ($preset === 'custom') {
            $from = Carbon::parse($request->query('from', today()->startOfMonth()->toDateString()))->startOfDay();
            $to = Carbon::parse($request->query('to', today()->toDateString()))->endOfDay();

            if ($to->lt($from)) {
                [$from, $to] = [$to, $from];
            }

            return ['start' => $from, 'end' => $to];
        }

        return $presets['month'];
    }
}
