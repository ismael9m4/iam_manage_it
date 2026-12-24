<?php

namespace App\Services\Inventory;

use App\Enums\DependencyKind;
use App\Enums\DetectionSource;
use App\Models\Dependency;
use App\Models\Equipment;
use App\Models\EquipmentResponsibility;
use App\Models\InventoryBaseline;
use App\Models\InventoryBaselineEquipment;
use App\Models\InventoryDetection;
use App\Models\Service;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inventario operativo (Fase 10): detección, identificación, responsables,
 * cobertura, inventario inicial y mapa de dependencias (D077-D081).
 */
class InventoryService
{
    /** @param array<string, mixed> $data */
    public function recordDetection(array $data, ?User $actor = null): InventoryDetection
    {
        return DB::transaction(function () use ($data, $actor) {
            $detection = InventoryDetection::create([
                'source' => $data['source'] ?? DetectionSource::Manual->value,
                'detected_at' => $data['detected_at'] ?? Carbon::now(),
                'raw_identifier' => $data['raw_identifier'] ?? null,
                'equipment_id' => ! empty($data['equipment_id']) ? (int) $data['equipment_id'] : null,
                'site_id' => ! empty($data['site_id']) ? (int) $data['site_id'] : null,
                'client_id' => ! empty($data['client_id']) ? (int) $data['client_id'] : null,
                'note' => $data['note'] ?? null,
                'created_by' => $actor?->id,
            ]);

            AuditLogger::logActor('inventory.detection_recorded', 'inventory', $detection, $actor, [
                'source' => $detection->source->value,
            ]);

            return $detection;
        });
    }

    /** Marca una detección como identificada vinculándola a un activo real. */
    public function identify(InventoryDetection $detection, Equipment $equipment, ?User $actor = null): InventoryDetection
    {
        return DB::transaction(function () use ($detection, $equipment, $actor) {
            // Append-only (D092): una detección se identifica una sola vez; no se reescribe.
            if ($detection->equipment_id !== null && (int) $detection->equipment_id !== (int) $equipment->id) {
                throw ValidationException::withMessages([
                    'equipment_id' => 'La detección ya está identificada con otro activo; registre una nueva detección.',
                ]);
            }
            if ((int) $detection->equipment_id === (int) $equipment->id) {
                return $detection->load('equipment.currentResponsibility.user');
            }

            $detection->equipment_id = $equipment->id;
            $detection->save();

            AuditLogger::logActor('inventory.detection_identified', 'inventory', $detection, $actor, [
                'equipment' => $equipment->internal_code,
            ]);

            return $detection->load('equipment.currentResponsibility.user');
        });
    }

    /** Responsable vigente append-only (una sola fila activa por equipo). */
    public function assignResponsible(Equipment $equipment, User $responsible, ?User $actor = null, ?string $reason = null, ?string $changeNumber = null): EquipmentResponsibility
    {
        return DB::transaction(function () use ($equipment, $responsible, $actor, $reason, $changeNumber) {
            EquipmentResponsibility::where('equipment_id', $equipment->id)
                ->whereNull('unassigned_at')
                ->update(['unassigned_at' => Carbon::now(), 'reason' => $reason ?: 'Reasignación']);

            $assignment = EquipmentResponsibility::create([
                'equipment_id' => $equipment->id,
                'user_id' => $responsible->id,
                'assigned_by' => $actor?->id ?? $responsible->id,
                'assigned_at' => Carbon::now(),
            ]);

            AuditLogger::logActor('inventory.responsible_assigned', 'inventory', $equipment, $actor, [
                'responsible_user_id' => $responsible->id,
                'responsible' => $responsible->name,
                'change' => $changeNumber,
            ], $reason);

            return $assignment;
        });
    }

    /**
     * Cambio de sede de un activo (D100). Nunca silencioso: audita origen/destino,
     * motivo y, si se indica, el cambio (CHG) que lo autoriza.
     */
    public function assignSite(Equipment $equipment, ?Site $site, User $actor, string $reason, ?string $changeNumber = null): Equipment
    {
        return DB::transaction(function () use ($equipment, $site, $actor, $reason, $changeNumber) {
            $from = $equipment->site_id;
            if ((int) $from === (int) $site?->id) {
                throw ValidationException::withMessages(['site_id' => 'El activo ya está en esa sede.']);
            }

            $equipment->site_id = $site?->id;
            $equipment->save();

            AuditLogger::logActor('inventory.site_changed', 'inventory', $equipment, $actor, [
                'from_site_id' => $from,
                'to_site_id' => $site?->id,
                'change' => $changeNumber,
            ], $reason);

            return $equipment;
        });
    }

    public function unassignResponsible(Equipment $equipment, ?User $actor = null, ?string $reason = null): void
    {
        DB::transaction(function () use ($equipment, $actor, $reason) {
            EquipmentResponsibility::where('equipment_id', $equipment->id)
                ->whereNull('unassigned_at')
                ->update(['unassigned_at' => Carbon::now(), 'reason' => $reason ?: 'Baja de responsable']);

            AuditLogger::logActor('inventory.responsible_unassigned', 'inventory', $equipment, $actor, null, $reason);
        });
    }

    /**
     * Cobertura = detecciones con equipo identificado Y responsable vigente / total.
     *
     * @param  array<string, mixed>  $filters
     * @return array{rows: Collection<int, array<int, string>>, total: int, identified: int, covered: int, percent: float}
     */
    public function coverage(array $filters): array
    {
        $detections = $this->coverageQuery($filters)
            ->with(['client', 'site', 'equipment.currentResponsibility.user'])
            ->orderByDesc('detected_at')
            ->get();

        $rows = $detections->map(function (InventoryDetection $detection) {
            $responsible = $detection->equipment?->currentResponsibility?->user;

            return [
                $detection->detected_at?->format('d/m/Y H:i') ?? '',
                $detection->source?->label() ?? '',
                $detection->client?->displayName() ?? '',
                $detection->site?->name ?? '',
                $detection->equipment?->internal_code ?? '',
                $responsible?->name ?? '',
                $detection->equipment_id !== null ? 'Sí' : 'No',
                $detection->isCovered() ? 'Sí' : 'No',
                $detection->raw_identifier ?? '',
            ];
        });

        $total = $detections->count();
        $identified = $detections->filter(fn (InventoryDetection $d) => $d->equipment_id !== null)->count();
        $covered = $detections->filter(fn (InventoryDetection $d) => $d->isCovered())->count();

        return [
            'rows' => $rows,
            'total' => $total,
            'identified' => $identified,
            'covered' => $covered,
            'percent' => self::percent($covered, $total),
        ];
    }

    /**
     * Sólo los agregados de cobertura (3 COUNT en SQL, sin cargar filas). Lo usan el
     * chat y los paneles; misma fórmula que coverage() (D077).
     *
     * @param  array<string, mixed>  $filters
     * @return array{total: int, identified: int, covered: int, percent: float}
     */
    public function coverageSummary(array $filters): array
    {
        $total = $this->coverageQuery($filters)->count();
        $identified = $this->coverageQuery($filters)->whereNotNull('equipment_id')->count();
        $covered = $this->coverageQuery($filters)
            ->whereHas('equipment.responsibilities', fn (Builder $q) => $q->whereNull('unassigned_at'))
            ->count();

        return [
            'total' => $total,
            'identified' => $identified,
            'covered' => $covered,
            'percent' => self::percent($covered, $total),
        ];
    }

    public static function percent(int $covered, int $total): float
    {
        return $total > 0 ? round(($covered / $total) * 100, 2) : 0.0;
    }

    /** Máximo de meses por consulta del inventario mensual (acota el costo). */
    public const MONTHLY_MAX_MONTHS = 36;

    /**
     * Inventario mensual (D078, revisado en D094): foto al CIERRE de cada mes (YYYY-MM)
     * de activos, servicios, sedes y responsables, más la cobertura del período.
     *
     * - Activos: equipos registrados hasta el cierre del mes (filtrables por sede/cliente).
     * - Con responsable: activos con una responsabilidad vigente AL CIERRE del mes
     *   (assigned_at <= cierre y unassigned_at NULL o posterior). Usa el historial
     *   append-only, por lo que un mes pasado no cambia al reasignar hoy.
     * - Servicios: servicios solicitados dentro del mes.
     * - Sedes: sedes activas creadas hasta el cierre del mes.
     * - Responsables: personas distintas responsables de algún activo al cierre del mes.
     * - Detectados / identificados / cubiertos / %: detecciones del mes (fórmula D077).
     *
     * @param  array<string, mixed>  $filters  from, to, site_id, client_id
     * @return Collection<int, array<int, string>>
     */
    public function monthly(array $filters): Collection
    {
        $from = Carbon::parse($filters['from'] ?? now()->startOfYear()->toDateString())->startOfMonth();
        $to = Carbon::parse($filters['to'] ?? now()->toDateString())->endOfMonth();
        if ($from->gt($to)) {
            throw ValidationException::withMessages(['from' => 'Desde no puede ser posterior a Hasta.']);
        }
        if ($from->diffInMonths($to) >= self::MONTHLY_MAX_MONTHS) {
            throw ValidationException::withMessages(['from' => 'El rango no puede superar '.self::MONTHLY_MAX_MONTHS.' meses.']);
        }

        $siteId = ! empty($filters['site_id']) ? (int) $filters['site_id'] : null;
        $clientId = ! empty($filters['client_id']) ? (int) $filters['client_id'] : null;

        $equipmentScope = function (Builder $q) use ($siteId, $clientId) {
            $q->when($siteId, fn (Builder $q) => $q->where('site_id', $siteId))
                ->when($clientId, fn (Builder $q) => $q->where('owner_client_id', $clientId));
        };

        $rows = collect();
        for ($cursor = $from->copy(); $cursor->lte($to); $cursor->addMonthNoOverflow()) {
            $start = $cursor->copy()->startOfMonth();
            $end = $cursor->copy()->endOfMonth();

            $activeAt = fn (Builder $q) => $q->where('assigned_at', '<=', $end)
                ->where(fn (Builder $w) => $w->whereNull('unassigned_at')->orWhere('unassigned_at', '>', $end));

            $assets = Equipment::query()->where('created_at', '<=', $end)->tap($equipmentScope)->count();
            $assetsWithResponsible = Equipment::query()->where('created_at', '<=', $end)->tap($equipmentScope)
                ->whereHas('responsibilities', $activeAt)->count();
            $responsibles = EquipmentResponsibility::query()->tap($activeAt)
                ->whereHas('equipment', $equipmentScope)
                ->distinct()->count('user_id');

            $services = Service::query()->whereBetween('requested_at', [$start, $end])
                ->when($siteId, fn (Builder $q) => $q->where('site_id', $siteId))
                ->when($clientId, fn (Builder $q) => $q->where('client_id', $clientId))
                ->count();
            $sites = Site::query()->where('active', true)->where('created_at', '<=', $end)
                ->when($siteId, fn (Builder $q) => $q->whereKey($siteId))
                ->when($clientId, fn (Builder $q) => $q->where('client_id', $clientId))
                ->count();

            $coverage = $this->coverageSummary([
                'from' => $start->toDateString(),
                'to' => $end->toDateString(),
                'site_id' => $siteId,
                'client_id' => $clientId,
            ]);

            $rows->push([
                $cursor->format('Y-m'),
                (string) $assets,
                (string) $assetsWithResponsible,
                (string) $services,
                (string) $sites,
                (string) $responsibles,
                (string) $coverage['total'],
                (string) $coverage['identified'],
                (string) $coverage['covered'],
                number_format($coverage['percent'], 2, ',', '.').'%',
            ]);
        }

        return $rows;
    }

    /**
     * Inventario inicial (D080, revisado en D093): foto append-only por (mes, sede).
     * Idempotente: si ya existe para esa clave se devuelve SIN modificarla, porque
     * reescribirla alteraría un registro histórico. `$created` indica si se generó.
     */
    public function createBaseline(string $month, ?int $siteId, ?User $actor = null, ?bool &$created = null): InventoryBaseline
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw ValidationException::withMessages(['month' => 'El mes debe tener formato YYYY-MM.']);
        }

        $siteKey = $siteId ? ('site_'.$siteId) : 'global';

        $existing = InventoryBaseline::where('month', $month)->where('site_key', $siteKey)->first();
        if ($existing) {
            $created = false;

            return $existing->load('items');
        }

        return DB::transaction(function () use ($month, $siteId, $siteKey, $actor, &$created) {
            $baseline = InventoryBaseline::create([
                'month' => $month,
                'site_key' => $siteKey,
                'site_id' => $siteId,
                'summary' => [],
                'created_by' => $actor?->id,
            ]);

            $equipment = Equipment::query()
                ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
                ->with(['equipmentType:id,name', 'site:id,code,name', 'currentResponsibility.user:id,name'])
                ->orderBy('id')
                ->get();

            $now = Carbon::now();
            $items = $equipment->map(fn (Equipment $item) => [
                'baseline_id' => $baseline->id,
                'equipment_id' => $item->id,
                'snapshot' => json_encode([
                    'internal_code' => $item->internal_code,
                    'type' => $item->equipmentType?->name,
                    'status' => $item->status?->value,
                    'site' => $item->site?->code,
                    'responsible_user_id' => $item->currentResponsibility?->user_id,
                    'responsible' => $item->currentResponsibility?->user?->name,
                ], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            foreach ($items->chunk(500) as $chunk) {
                InventoryBaselineEquipment::insert($chunk->all());
            }

            $byType = $equipment->groupBy(fn (Equipment $e) => $e->equipmentType?->name ?? 'Sin tipo')->map->count();
            $baseline->summary = [
                'equipment' => $equipment->count(),
                'with_responsible' => $equipment->filter(fn (Equipment $e) => $e->currentResponsibility !== null)->count(),
                'responsibles' => $equipment->pluck('currentResponsibility.user_id')->filter()->unique()->count(),
                'by_type' => $byType->sortKeys()->all(),
                'site' => $siteId ? Site::find($siteId)?->code : null,
                'taken_at' => $now->toIso8601String(),
            ];
            $baseline->save();

            AuditLogger::logActor('inventory.baseline_created', 'inventory', $baseline, $actor, [
                'month' => $month,
                'site_key' => $siteKey,
                'equipment' => $baseline->summary['equipment'],
            ]);

            $created = true;

            return $baseline->load('items');
        });
    }

    /** @param array<string, mixed> $data */
    public function createDependency(array $data, ?User $actor = null): Dependency
    {
        if ($data['source_type'] === $data['target_type'] && (int) $data['source_id'] === (int) $data['target_id']) {
            throw ValidationException::withMessages(['target_ref' => 'Un elemento no puede depender de sí mismo.']);
        }

        $kind = $data['kind'] ?? DependencyKind::DependsOn->value;
        $duplicate = Dependency::where([
            'source_type' => $data['source_type'], 'source_id' => (int) $data['source_id'],
            'target_type' => $data['target_type'], 'target_id' => (int) $data['target_id'],
            'kind' => $kind,
        ])->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['target_ref' => 'La dependencia ya está registrada.']);
        }

        $dependency = Dependency::create([
            'source_type' => $data['source_type'],
            'source_id' => (int) $data['source_id'],
            'target_type' => $data['target_type'],
            'target_id' => (int) $data['target_id'],
            'kind' => $kind,
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor?->id,
        ]);

        AuditLogger::logActor('inventory.dependency_created', 'inventory', $dependency, $actor);

        return $dependency;
    }

    public function deleteDependency(Dependency $dependency, ?User $actor = null): void
    {
        AuditLogger::logActor('inventory.dependency_deleted', 'inventory', $dependency, $actor, $dependency->toArray());
        $dependency->delete();
    }

    /** Tope de aristas cargadas para la vista jerárquica. */
    public const GRAPH_MAX_EDGES = 500;

    /**
     * Consulta de dependencias filtrada por sede y/o activo (D081).
     *
     * - Activo: aristas donde el activo es origen o destino.
     * - Sede: aristas que tocan la sede, o activos/servicios/tickets ubicados en ella.
     *
     * @param  array{site_id?: int|string|null, equipment_id?: int|string|null}  $filters
     */
    public function dependencyQuery(array $filters): Builder
    {
        $query = Dependency::query()->with(['source', 'target']);

        if (! empty($filters['equipment_id'])) {
            $equipmentId = (int) $filters['equipment_id'];
            $query->where(fn (Builder $q) => $q
                ->where(fn (Builder $w) => $w->where('source_type', 'equipment')->where('source_id', $equipmentId))
                ->orWhere(fn (Builder $w) => $w->where('target_type', 'equipment')->where('target_id', $equipmentId)));
        }

        if (! empty($filters['site_id'])) {
            $siteId = (int) $filters['site_id'];
            $ids = [
                'site' => [$siteId],
                'equipment' => Equipment::where('site_id', $siteId)->pluck('id')->all(),
                'service' => Service::where('site_id', $siteId)->pluck('id')->all(),
                'ticket' => Ticket::where('site_id', $siteId)->pluck('id')->all(),
            ];
            $query->where(function (Builder $q) use ($ids) {
                foreach (['source', 'target'] as $side) {
                    foreach ($ids as $type => $list) {
                        if ($list !== []) {
                            $q->orWhere(fn (Builder $w) => $w->where("{$side}_type", $type)->whereIn("{$side}_id", $list));
                        }
                    }
                }
            });
        }

        return $query;
    }

    /**
     * Vista jerárquica "qué depende de qué": raíces = elementos que dependen de
     * otros y de los que nadie depende; hijos = aquello de lo que dependen.
     * Protegida contra ciclos y con profundidad máxima.
     *
     * @param  Collection<int, Dependency>  $edges  aristas con source/target cargados
     * @return array<int, array{key: string, label: string, kind: ?string, children: array<int, mixed>, cycle: bool}>
     */
    public function dependencyTree(Collection $edges, int $maxDepth = 6): array
    {
        $children = [];
        $labels = [];
        $targets = [];
        foreach ($edges as $edge) {
            $from = $edge->source_type.':'.$edge->source_id;
            $to = $edge->target_type.':'.$edge->target_id;
            $labels[$from] = self::nodeLabel($edge->source_type, $edge->source, (int) $edge->source_id);
            $labels[$to] = self::nodeLabel($edge->target_type, $edge->target, (int) $edge->target_id);
            $children[$from][] = ['key' => $to, 'kind' => $edge->kind?->label()];
            $targets[$to] = true;
        }

        $roots = array_values(array_filter(array_keys($children), fn ($key) => ! isset($targets[$key])));
        if ($roots === [] && $children !== []) {
            $roots = [array_key_first($children)]; // grafo totalmente cíclico
        }

        $build = function (string $key, ?string $kind, array $path, int $depth) use (&$build, $children, $labels, $maxDepth): array {
            $cycle = in_array($key, $path, true);
            $node = ['key' => $key, 'label' => $labels[$key] ?? $key, 'kind' => $kind, 'children' => [], 'cycle' => $cycle];
            if ($cycle || $depth >= $maxDepth) {
                return $node;
            }
            foreach ($children[$key] ?? [] as $child) {
                $node['children'][] = $build($child['key'], $child['kind'], [...$path, $key], $depth + 1);
            }

            return $node;
        };

        return array_map(fn ($root) => $build($root, null, [], 0), $roots);
    }

    /** Etiqueta legible de un nodo del mapa (nunca expone datos sensibles). */
    public static function nodeLabel(string $type, ?object $model, int $id): string
    {
        if ($model === null) {
            return ucfirst($type).' #'.$id.' (no disponible)';
        }

        return match ($type) {
            'equipment' => 'Activo '.$model->internal_code,
            'site' => 'Sede '.$model->code.' · '.$model->name,
            'service' => 'Servicio '.$model->number,
            'ticket' => 'Ticket '.$model->number,
            default => ucfirst($type).' #'.$id,
        };
    }

    /**
     * Resuelve un código legible (EQ-…, SIT-…, número de servicio, TKT-…) al ID interno.
     */
    public function resolveReference(string $type, string $reference): ?int
    {
        $reference = strtoupper(trim($reference));
        if ($reference === '') {
            return null;
        }

        $id = match ($type) {
            'equipment' => Equipment::where('internal_code', $reference)->value('id'),
            'site' => Site::where('code', $reference)->value('id'),
            'service' => Service::where('number', $reference)->value('id'),
            'ticket' => Ticket::where('number', $reference)->value('id'),
            default => null,
        };

        return $id !== null ? (int) $id : null;
    }

    /** @param array<string, mixed> $filters */
    private function coverageQuery(array $filters): Builder
    {
        $query = InventoryDetection::query();

        if (! empty($filters['from'])) {
            $query->where('detected_at', '>=', Carbon::parse($filters['from'])->startOfDay());
        }
        if (! empty($filters['to'])) {
            $query->where('detected_at', '<=', Carbon::parse($filters['to'])->endOfDay());
        }
        if (! empty($filters['site_id'])) {
            $query->where('site_id', (int) $filters['site_id']);
        }
        if (! empty($filters['client_id'])) {
            $query->where('client_id', (int) $filters['client_id']);
        }
        if (! empty($filters['responsible_user_id'])) {
            $query->whereHas('equipment.responsibilities', fn (Builder $q) => $q
                ->whereNull('unassigned_at')
                ->where('user_id', (int) $filters['responsible_user_id']));
        }

        return $query;
    }
}
