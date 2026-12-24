<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignEquipmentSiteRequest;
use App\Http\Requests\AssignResponsibleRequest;
use App\Http\Requests\IdentifyDetectionRequest;
use App\Http\Requests\StoreBaselineRequest;
use App\Http\Requests\StoreDependencyRequest;
use App\Http\Requests\StoreDetectionRequest;
use App\Models\Dependency;
use App\Models\Equipment;
use App\Models\InventoryBaseline;
use App\Models\InventoryDetection;
use App\Models\Site;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Inventario operativo (Fase 10): detecciones, responsables, cobertura, dependencias y baseline. */
class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $coverage = $this->inventory->coverage($request->only(['from', 'to', 'site_id', 'client_id', 'responsible_user_id']));

        return view('inventory.index', [
            'coverage' => $coverage,
            'sites' => Site::where('active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function detections(Request $request): View
    {
        $query = InventoryDetection::with(['client', 'site', 'equipment.currentResponsibility.user']);
        if ($request->filled('site_id')) {
            $query->where('site_id', (int) $request->input('site_id'));
        }
        if ($request->filled('q')) {
            $query->where('raw_identifier', 'like', '%'.$request->string('q')->toString().'%');
        }

        return view('inventory.detections', [
            'detections' => $query->orderByDesc('detected_at')->paginate(15)->withQueryString(),
            'sites' => Site::where('active', true)->orderBy('name')->get(['id', 'name']),
            // Sugerencias acotadas: el formulario acepta cualquier código interno válido.
            'equipment' => Equipment::orderByDesc('id')->limit(200)->pluck('internal_code'),
        ]);
    }

    public function storeDetection(StoreDetectionRequest $request): RedirectResponse
    {
        $this->inventory->recordDetection($request->validated(), $request->user());

        return redirect()->route('inventory.detections')->with('success', 'Detección registrada.');
    }

    public function identify(IdentifyDetectionRequest $request, InventoryDetection $detection): RedirectResponse
    {
        $equipment = $request->filled('equipment_id')
            ? Equipment::findOrFail((int) $request->input('equipment_id'))
            : Equipment::where('internal_code', strtoupper(trim((string) $request->input('equipment_code'))))->firstOrFail();
        $this->inventory->identify($detection, $equipment, $request->user());

        return redirect()->route('inventory.detections')->with('success', 'Activo identificado.');
    }

    public function assignResponsible(AssignResponsibleRequest $request, Equipment $equipment): RedirectResponse
    {
        $this->inventory->assignResponsible(
            $equipment,
            User::findOrFail((int) $request->input('user_id')),
            $request->user(),
            $request->input('reason'),
            $request->input('change_number') ? strtoupper($request->input('change_number')) : null,
        );

        return redirect()->route('equipment.show', $equipment)->with('success', 'Responsable asignado.');
    }

    public function assignSite(AssignEquipmentSiteRequest $request, Equipment $equipment): RedirectResponse
    {
        $data = $request->validated();
        $this->inventory->assignSite(
            $equipment,
            ! empty($data['site_id']) ? Site::findOrFail((int) $data['site_id']) : null,
            $request->user(),
            $data['reason'],
            ! empty($data['change_number']) ? strtoupper($data['change_number']) : null,
        );

        return redirect()->route('equipment.show', $equipment)->with('success', 'Sede del activo actualizada.');
    }

    public function unassignResponsible(Request $request, Equipment $equipment): RedirectResponse
    {
        $this->authorize('inventory.update');
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:255']])['reason'] ?? null;
        $this->inventory->unassignResponsible($equipment, $request->user(), $reason);

        return redirect()->route('equipment.show', $equipment)->with('success', 'Responsable retirado.');
    }

    /** Mapa "qué depende de qué" filtrable por sede y/o activo (D081). */
    public function dependencies(Request $request): View
    {
        $filters = $request->validate([
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'equipment' => ['nullable', 'string', 'max:64'],
        ]);

        $equipment = ! empty($filters['equipment'])
            ? Equipment::where('internal_code', strtoupper(trim($filters['equipment'])))->first(['id', 'internal_code'])
            : null;

        $graphFilters = [
            'site_id' => $filters['site_id'] ?? null,
            // Código inexistente => sin resultados (no se ignora el filtro).
            'equipment_id' => ! empty($filters['equipment']) ? ($equipment?->id ?? -1) : null,
        ];

        $edges = $this->inventory->dependencyQuery($graphFilters)
            ->orderBy('id')
            ->limit(InventoryService::GRAPH_MAX_EDGES)
            ->get();

        return view('inventory.dependencies', [
            'dependencies' => $this->inventory->dependencyQuery($graphFilters)->orderByDesc('id')->paginate(20)->withQueryString(),
            'tree' => $this->inventory->dependencyTree($edges),
            'truncated' => $edges->count() >= InventoryService::GRAPH_MAX_EDGES,
            'sites' => Site::where('active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'filters' => $filters,
        ]);
    }

    public function storeDependency(StoreDependencyRequest $request): RedirectResponse
    {
        $this->inventory->createDependency($request->payload(), $request->user());

        return redirect()->route('inventory.dependencies')->with('success', 'Dependencia registrada.');
    }

    public function deleteDependency(Dependency $dependency): RedirectResponse
    {
        $this->authorize('delete', $dependency);
        $this->inventory->deleteDependency($dependency, request()->user());

        return redirect()->route('inventory.dependencies')->with('success', 'Dependencia eliminada.');
    }

    public function baselines(): View
    {
        return view('inventory.baselines', [
            'baselines' => InventoryBaseline::with('site')->orderByDesc('month')->paginate(15),
            'sites' => Site::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeBaseline(StoreBaselineRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $created = null;
        $this->inventory->createBaseline($data['month'], ! empty($data['site_id']) ? (int) $data['site_id'] : null, $request->user(), $created);

        return redirect()->route('inventory.baselines')->with(
            'success',
            $created ? 'Inventario inicial generado.' : 'El inventario inicial de ese mes y sede ya existía; no se modificó.'
        );
    }
}
