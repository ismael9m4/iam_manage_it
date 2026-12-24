<?php

namespace App\Services\Reports;

use App\Enums\FinancialMovementType;
use App\Enums\GuaranteePeriodUnit;
use App\Enums\ServiceStatus;
use App\Models\Budget;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\FinancialMovement;
use App\Models\Guarantee;
use App\Models\LaboratoryEntry;
use App\Models\Service;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Motor de reportes Fase 8 (#32). Cada reporte expone columnas de DISPLAY
 * (strings listas para CSV/PDF/vista) + un resumen agregado. Formato: CSV y PDF (D031).
 * Los filtros aplicados se devuelven siempre para repetir la exportación exacta.
 */
class ReportService
{
    /** Máximo de filas visibles en la previsualización web (la exportación no limita). */
    public const PREVIEW_LIMIT = 500;

    public function definitions(): array
    {
        return [
            new ReportDefinition('clients', 'Clientes', 'Clientes con estado, saldo y contacto.', 'clients'),
            new ReportDefinition('services', 'Servicios', 'Órdenes de servicio por período y estado.', 'services'),
            new ReportDefinition('financial', 'Movimientos financieros', 'Ledger de movimientos por período y tipo.', 'financial'),
            new ReportDefinition('budgets', 'Presupuestos', 'Presupuestos por fecha de emisión y estado.', 'budgets'),
            new ReportDefinition('equipment', 'Equipos', 'Equipos por propietario, tipo y estado.', 'equipment'),
            new ReportDefinition('laboratory', 'Laboratorio', 'Ingresos a laboratorio por período.', 'laboratory'),
            new ReportDefinition('guarantees', 'Garantías', 'Garantías vigentes, por vencer, vencidas y anuladas.', 'guarantees'),
            // Fase 10 (D078): cobertura de inventario e inventario mensual.
            new ReportDefinition('inventory_coverage', 'Cobertura de inventario', 'Activos detectados, identificados y con responsable vigente.', 'inventory'),
            new ReportDefinition('inventory_monthly', 'Inventario mensual', 'Activos, servicios, sedes y responsables por mes.', 'inventory'),
        ];
    }

    public function definition(string $key): ?ReportDefinition
    {
        foreach ($this->definitions() as $definition) {
            if ($definition->key === $key) {
                return $definition;
            }
        }

        return null;
    }

    /**
     * Ejecuta un reporte con sus filtros.
     *
     * @param  array<string, mixed>  $filters
     * @param  int|null  $limit  null = sin límite (exportación)
     * @return array{definition: ReportDefinition, headers: array<int, string>, rows: Collection<int, array<int, string>>, summary: array<string, int|string|float>, filters: array<string, mixed>}
     */
    public function run(string $key, array $filters, ?int $limit = null): array
    {
        $definition = $this->definition($key) ?? throw new \InvalidArgumentException("Reporte desconocido: {$key}");

        return match ($key) {
            'clients' => $this->clients($definition, $filters, $limit),
            'services' => $this->services($definition, $filters, $limit),
            'financial' => $this->financial($definition, $filters, $limit),
            'budgets' => $this->budgets($definition, $filters, $limit),
            'equipment' => $this->equipment($definition, $filters, $limit),
            'laboratory' => $this->laboratory($definition, $filters, $limit),
            'guarantees' => $this->guarantees($definition, $filters, $limit),
            'inventory_coverage' => $this->inventoryCoverage($definition, $filters, $limit),
            'inventory_monthly' => $this->inventoryMonthly($definition, $filters, $limit),
            default => throw new \InvalidArgumentException("Reporte desconocido: {$key}"),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function normalizeFilters(string $key, array $filters): array
    {
        return match ($key) {
            'clients' => [
                'status' => $filters['status'] ?? 'all',
                'financial_status' => $filters['financial_status'] ?? 'all',
                'q' => trim((string) ($filters['q'] ?? '')),
            ],
            'services' => [
                'from' => $this->date($filters['from'] ?? null),
                'to' => $this->date($filters['to'] ?? null),
                'status' => $filters['status'] ?? 'all',
                'type' => $filters['type'] ?? 'all',
            ],
            'financial' => [
                'from' => $this->date($filters['from'] ?? null),
                'to' => $this->date($filters['to'] ?? null),
                'type' => $filters['type'] ?? 'all',
            ],
            'budgets' => [
                'from' => $this->date($filters['from'] ?? null),
                'to' => $this->date($filters['to'] ?? null),
                'status' => $filters['status'] ?? 'all',
            ],
            'equipment' => [
                'status' => $filters['status'] ?? 'all',
                'type' => $filters['type'] ?? 'all',
                'q' => trim((string) ($filters['q'] ?? '')),
            ],
            'laboratory' => [
                'from' => $this->date($filters['from'] ?? null),
                'to' => $this->date($filters['to'] ?? null),
                'status' => $filters['status'] ?? 'all',
            ],
            'guarantees' => [
                'state' => $filters['state'] ?? 'all',
            ],
            'inventory_coverage' => [
                'from' => $this->date($filters['from'] ?? null),
                'to' => $this->date($filters['to'] ?? null),
                'site_id' => $this->idFilter($filters['site_id'] ?? null),
                'client_id' => $this->idFilter($filters['client_id'] ?? null),
                'responsible_user_id' => $this->idFilter($filters['responsible_user_id'] ?? null),
            ],
            'inventory_monthly' => $this->monthlyFilters($filters),
            default => throw new \InvalidArgumentException("Reporte desconocido: {$key}"),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{definition: ReportDefinition, headers: array<int, string>, rows: Collection<int, array<int, string>>, summary: array<string, int|string|float>, filters: array<string, mixed>}
     */
    private function clients(ReportDefinition $definition, array $filters, ?int $limit): array
    {
        $query = Client::query()->withSum('financialMovements as saldo', 'amount');

        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }
        if ($filters['financial_status'] !== 'all') {
            $query->where('financial_status', $filters['financial_status']);
        }
        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';
            $query->where(function ($q) use ($like) {
                $q->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('company_name', 'like', $like)
                    ->orWhere('trade_name', 'like', $like)
                    ->orWhere('dni', 'like', $like)
                    ->orWhere('cuit', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $clients = $query->orderBy('id')->limit($limit)->get();

        $rows = $clients->map(function (Client $client) {
            return [
                $client->type?->label() ?? $client->type,
                $client->displayName(),
                $client->dni ?: ($client->cuit ?: ''),
                $client->email ?? '',
                $client->mobile ?? ($client->phone ?? ''),
                $client->status?->label() ?? $client->status,
                $client->financial_status?->label() ?? $client->financial_status,
                number_format((float) $client->saldo, 2),
            ];
        });

        return [
            'definition' => $definition,
            'headers' => ['Tipo', 'Cliente', 'Documento', 'Email', 'Teléfono', 'Estado contractual', 'Estado financiero', 'Saldo'],
            'rows' => $rows,
            'summary' => ['total' => $rows->count()],
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{definition: ReportDefinition, headers: array<int, string>, rows: Collection<int, array<int, string>>, summary: array<string, int|string|float>, filters: array<string, mixed>}
     */
    private function services(ReportDefinition $definition, array $filters, ?int $limit): array
    {
        $query = Service::query()->with(['client', 'currentAssignment.specialist']);

        $this->applyDateRange($query, 'requested_at', $filters['from'], $filters['to']);
        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }
        if ($filters['type'] !== 'all') {
            $query->where('service_type', $filters['type']);
        }

        $services = $query->orderByDesc('requested_at')->limit($limit)->get();

        $rows = $services->map(function (Service $service) {
            return [
                $service->number,
                $service->requested_at?->format('d/m/Y H:i') ?? '',
                $service->client?->displayName() ?? '',
                $service->service_type?->label() ?? $service->service_type,
                $service->priority?->label() ?? '',
                $service->status?->label() ?? $service->status,
                $service->finished_at?->format('d/m/Y H:i') ?? '',
                $service->time_spent_minutes !== null ? (string) $service->time_spent_minutes : '',
                // POST-F9 #9: Técnico al FINAL de la fila; $row[5] sigue siendo Estado.
                $service->currentAssignment?->specialist?->displayName() ?? '',
            ];
        });

        return [
            'definition' => $definition,
            'headers' => ['Número', 'Fecha solicitud', 'Cliente', 'Tipo', 'Prioridad', 'Estado', 'Fecha cierre', 'Duración (min)', 'Técnico'],
            'rows' => $rows,
            'summary' => [
                'total' => $rows->count(),
                'abiertos' => $rows->filter(fn (array $row) => in_array($row[5], [
                    ServiceStatus::Pending->label(),
                    ServiceStatus::Scheduled->label(),
                    ServiceStatus::Assigned->label(),
                    ServiceStatus::InProgress->label(),
                    ServiceStatus::WaitingParts->label(),
                ], true))->count(),
            ],
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{definition: ReportDefinition, headers: array<int, string>, rows: Collection<int, array<int, string>>, summary: array<string, int|string|float>, filters: array<string, mixed>}
     */
    private function financial(ReportDefinition $definition, array $filters, ?int $limit): array
    {
        $query = FinancialMovement::query()->with(['client', 'paymentMethod']);

        $this->applyDateRange($query, 'occurred_at', $filters['from'], $filters['to']);
        if ($filters['type'] !== 'all') {
            $query->where('type', $filters['type']);
        }

        $movements = $query->orderByDesc('occurred_at')->limit($limit)->get();

        $billed = 0.0;
        $received = 0.0;

        $rows = $movements->map(function (FinancialMovement $movement) use (&$billed, &$received) {
            $amount = (float) $movement->amount;
            if (in_array($movement->type, [FinancialMovementType::Charge, FinancialMovementType::Debit], true)) {
                $billed += $amount;
            } elseif (in_array($movement->type, [FinancialMovementType::Payment, FinancialMovementType::Credit], true)) {
                $received += abs($amount);
            }

            return [
                $movement->occurred_at?->format('d/m/Y H:i') ?? '',
                $movement->client?->displayName() ?? '',
                $movement->type?->label() ?? $movement->type,
                $movement->subtype ?? '',
                $movement->concept ?: '',
                $movement->reference ?? '',
                $movement->paymentMethod?->name ?? '',
                $amount < 0
                    ? '-'.number_format(abs($amount), 2)
                    : ($amount > 0 ? '+'.number_format($amount, 2) : '0.00'),
                $movement->charge_status?->label() ?? '',
            ];
        });

        return [
            'definition' => $definition,
            'headers' => ['Fecha', 'Cliente', 'Tipo', 'Subtipo', 'Concepto', 'Referencia', 'Método', 'Importe', 'Estado cargo'],
            'rows' => $rows,
            'summary' => [
                'total' => $rows->count(),
                'cobrado' => round($received, 2),
                'cargado' => round($billed, 2),
            ],
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{definition: ReportDefinition, headers: array<int, string>, rows: Collection<int, array<int, string>>, summary: array<string, int|string|float>, filters: array<string, mixed>}
     */
    private function budgets(ReportDefinition $definition, array $filters, ?int $limit): array
    {
        $query = Budget::query()->with(['client', 'equipment']);

        $this->applyDateRange($query, 'issue_date', $filters['from'], $filters['to']);
        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        $budgets = $query->orderByDesc('issue_date')->limit($limit)->get();

        $totalAmount = 0.0;

        $rows = $budgets->map(function (Budget $budget) use (&$totalAmount) {
            $total = (float) $budget->total;
            $totalAmount += $total;

            return [
                $budget->number,
                $budget->issue_date?->format('d/m/Y') ?? '',
                $budget->client?->displayName() ?? '',
                $budget->equipment?->internal_code ?? '',
                $budget->status?->label() ?? $budget->status,
                number_format((float) $budget->subtotal, 2),
                number_format((float) $budget->tax_amount, 2),
                number_format($total, 2),
            ];
        });

        return [
            'definition' => $definition,
            'headers' => ['Número', 'Fecha emisión', 'Cliente', 'Equipo', 'Estado', 'Subtotal', 'Impuesto', 'Total'],
            'rows' => $rows,
            'summary' => ['total' => $rows->count(), 'importe' => round($totalAmount, 2)],
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{definition: ReportDefinition, headers: array<int, string>, rows: Collection<int, array<int, string>>, summary: array<string, int|string|float>, filters: array<string, mixed>}
     */
    private function equipment(ReportDefinition $definition, array $filters, ?int $limit): array
    {
        $query = Equipment::query()->with(['equipmentType', 'ownerClient']);

        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }
        if ($filters['type'] !== 'all') {
            $query->where('equipment_type_id', (int) $filters['type']);
        }
        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';
            $query->where(function ($q) use ($like) {
                $q->where('internal_code', 'like', $like)
                    ->orWhere('serial_number', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('model', 'like', $like);
            });
        }

        $equipment = $query->orderBy('internal_code')->limit($limit)->get();

        $rows = $equipment->map(function (Equipment $item) {
            return [
                $item->internal_code,
                $item->equipmentType?->name ?? '',
                trim(($item->brand ?? '').' '.($item->model ?? '')),
                $item->serial_number ?? '',
                $item->ownerClient?->displayName() ?? '',
                $item->status?->label() ?? $item->status,
                $item->condition?->label() ?? '',
            ];
        });

        return [
            'definition' => $definition,
            'headers' => ['Código', 'Tipo', 'Marca / Modelo', 'Serie', 'Propietario', 'Estado', 'Condición'],
            'rows' => $rows,
            'summary' => ['total' => $rows->count()],
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{definition: ReportDefinition, headers: array<int, string>, rows: Collection<int, array<int, string>>, summary: array<string, int|string|float>, filters: array<string, mixed>}
     */
    private function laboratory(ReportDefinition $definition, array $filters, ?int $limit): array
    {
        $query = LaboratoryEntry::query()->with('client');

        $this->applyDateRange($query, 'entry_datetime', $filters['from'], $filters['to']);
        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        $entries = $query->orderByDesc('entry_datetime')->limit($limit)->get();

        $rows = $entries->map(function (LaboratoryEntry $entry) {
            return [
                $entry->number,
                $entry->entry_datetime?->format('d/m/Y H:i') ?? '',
                $entry->client?->displayName() ?? '',
                $entry->status?->label() ?? $entry->status,
                $entry->exit_datetime?->format('d/m/Y H:i') ?? '',
            ];
        });

        return [
            'definition' => $definition,
            'headers' => ['Número', 'Fecha entrada', 'Cliente', 'Estado', 'Fecha egreso'],
            'rows' => $rows,
            'summary' => ['total' => $rows->count()],
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{definition: ReportDefinition, headers: array<int, string>, rows: Collection<int, array<int, string>>, summary: array<string, int|string|float>, filters: array<string, mixed>}
     */
    private function guarantees(ReportDefinition $definition, array $filters, ?int $limit): array
    {
        $query = Guarantee::query()->with(['service', 'equipment', 'client']);

        match ($filters['state']) {
            'vigente' => $query->where('status', 'active')->where('end_date', '>', today()->addDays(30)),
            'por_vencer' => $query->where('status', 'active')
                ->where('end_date', '>=', today())
                ->where('end_date', '<=', today()->addDays(30)),
            'vencida' => $query->where('status', 'active')->where('end_date', '<', today()),
            'anulada' => $query->where('status', 'annulled'),
            default => null,
        };

        $guarantees = $query->orderBy('end_date')->limit($limit)->get();

        $rows = $guarantees->map(function (Guarantee $guarantee) {
            $periodUnit = GuaranteePeriodUnit::tryFrom((string) ($guarantee->period_unit ?? ''))?->label()
                ?? ($guarantee->period_unit ?? '');
            $parameterValue = $guarantee->period_value ?? '';

            return [
                $guarantee->service?->number ?? '',
                $guarantee->equipment?->internal_code ?? '',
                $guarantee->client?->displayName() ?? '',
                $guarantee->start_date?->format('d/m/Y') ?? '',
                $guarantee->end_date?->format('d/m/Y') ?? '',
                "{$parameterValue} {$periodUnit}",
                $guarantee->stateLabel(),
            ];
        });

        return [
            'definition' => $definition,
            'headers' => ['Servicio', 'Equipo', 'Cliente', 'Inicio', 'Fin', 'Período', 'Estado'],
            'rows' => $rows,
            'summary' => ['total' => $rows->count()],
            'filters' => $filters,
        ];
    }

    /** @param array<string, mixed> $filters */
    private function inventoryCoverage(ReportDefinition $definition, array $filters, ?int $limit): array
    {
        $data = (new InventoryService)->coverage($filters);
        $rows = $limit ? $data['rows']->take($limit) : $data['rows'];

        return [
            'definition' => $definition,
            'headers' => ['Detectado', 'Origen', 'Cliente', 'Sede', 'Equipo', 'Responsable', 'Identificado', 'Cubierto', 'Identificador detectado'],
            'rows' => $rows,
            'summary' => [
                'total' => $data['total'],
                'identificados' => $data['identified'],
                'cubiertos' => $data['covered'],
                'cobertura' => number_format($data['percent'], 2).'%',
            ],
            'filters' => $filters,
        ];
    }

    /** @param array<string, mixed> $filters */
    private function inventoryMonthly(ReportDefinition $definition, array $filters, ?int $limit): array
    {
        $rows = (new InventoryService)->monthly($filters);
        if ($limit) {
            $rows = $rows->take($limit);
        }

        return [
            'definition' => $definition,
            'headers' => ['Mes', 'Activos', 'Activos con responsable', 'Servicios', 'Sedes activas', 'Responsables', 'Detectados', 'Identificados', 'Cubiertos', 'Cobertura'],
            'rows' => $rows,
            'summary' => [
                'meses' => $rows->count(),
                'activos_al_cierre' => (int) ($rows->last()[1] ?? 0),
                'servicios' => $rows->sum(fn ($row) => (int) $row[3]),
            ],
            'filters' => $filters,
        ];
    }

    /**
     * Aplica rango de fechas inclusive sobre una columna datetime/date.
     *
     * @param  Builder|\Illuminate\Database\Query\Builder  $query
     */
    private function applyDateRange($query, string $column, ?Carbon $from, ?Carbon $to): void
    {
        if ($from) {
            $query->where($column, '>=', $from->copy()->startOfDay());
        }
        if ($to) {
            $query->where($column, '<=', $to->copy()->endOfDay());
        }
    }

    /**
     * Filtros del inventario mensual: `month` (YYYY-MM) fija un único mes y tiene
     * prioridad sobre el rango from/to.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function monthlyFilters(array $filters): array
    {
        $month = (string) ($filters['month'] ?? '');
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
            $from = $start;
            $to = $start->copy()->endOfMonth();
        } else {
            $month = '';
            $from = $this->date($filters['from'] ?? null);
            $to = $this->date($filters['to'] ?? null);
        }

        return [
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'site_id' => $this->idFilter($filters['site_id'] ?? null),
            'client_id' => $this->idFilter($filters['client_id'] ?? null),
        ];
    }

    /** ID numérico positivo como string, o '' (filtros de reportes). */
    private function idFilter(mixed $value): string
    {
        $value = (string) $value;

        return ctype_digit($value) && (int) $value > 0 ? $value : '';
    }

    private function date(mixed $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
