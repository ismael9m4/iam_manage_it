<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentStatus;
use App\Http\Requests\ChangeEquipmentLocationRequest;
use App\Http\Requests\ChangeEquipmentStatusRequest;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\Site;
use App\Models\User;
use App\Services\EquipmentQrService;
use App\Services\EquipmentService;
use App\Services\EquipmentTopologyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Equipment::class);

        $equipment = Equipment::query()
            ->with('equipmentType', 'ownerClient')
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('equipment_type_id'), fn ($q, $type) => $q->where('equipment_type_id', $type))
            ->search($request->query('q'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('equipment.index', [
            'equipment' => $equipment,
            'equipmentTypes' => EquipmentType::active()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Equipment::class);

        return view('equipment.create', [
            'equipmentTypes' => EquipmentType::active()->with('attributeDefinitions.options')->orderBy('name')->get(),
            'clients' => Client::orderBy('company_name')->orderBy('first_name')->get(),
            'statuses' => EquipmentStatus::values(),
        ]);
    }

    // ------------------------------------------------------------------
    // F9-F — Red (jerarquía padre->hijo, DR §10 opción A).
    // ------------------------------------------------------------------

    public function tree(Request $request, EquipmentTopologyService $topology): View
    {
        $this->authorize('viewAny', Equipment::class);

        return view('equipment.tree', [
            'tree' => $topology->getTree(),
            'equipment' => Equipment::query()->with('equipmentType')->orderBy('internal_code')->get(),
        ]);
    }

    public function assignParent(Request $request, Equipment $equipment, EquipmentTopologyService $topology): RedirectResponse
    {
        $this->authorize('update', $equipment);

        $validated = $request->validate([
            'parent_equipment_id' => ['nullable', 'exists:equipment,ulid'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $parent = $validated['parent_equipment_id']
            ? Equipment::where('ulid', $validated['parent_equipment_id'])->firstOrFail()
            : null;

        try {
            $topology->setParent($equipment, $parent, $request->user(), $validated['reason'] ?? null);
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Vínculo de red actualizado.');
    }

    public function removeParent(Request $request, Equipment $equipment, EquipmentTopologyService $topology): RedirectResponse
    {
        $this->authorize('update', $equipment);

        $topology->removeParent($equipment, $request->user());

        return back()->with('success', 'Equipo desconectado de la red.');
    }

    public function store(StoreEquipmentRequest $request, EquipmentService $service): RedirectResponse
    {
        $type = EquipmentType::findOrFail($request->validated()['equipment_type_id']);

        $equipment = $service->create(
            $type,
            collect($request->validated())->except('attributes')->toArray(),
            $request->validated()['attributes'] ?? [],
            $request->user(),
        );

        return redirect()->route('equipment.show', $equipment)
            ->with('success', 'Equipo registrado correctamente.');
    }

    public function show(Equipment $equipment): View
    {
        $this->authorize('view', $equipment);

        $equipment->load([
            'equipmentType.attributeDefinitions.options', 'attributeValues.definition',
            'ownerClient', 'currentAffiliation', 'qrIdentity', 'attachments',
            'site', 'currentResponsibility.user',
        ]);

        return view('equipment.show', [
            'equipment' => $equipment,
            'responsibleUsers' => User::where('active', true)->orderBy('name')->get(['id', 'name']),
            'sites' => Site::where('active', true)->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function edit(Equipment $equipment): View
    {
        $this->authorize('update', $equipment);

        $equipment->load(['attributeValues', 'equipmentType.attributeDefinitions.options']);
        $definitions = $equipment->equipmentType?->attributeDefinitions ?? collect();

        return view('equipment.edit', [
            'equipment' => $equipment,
            'equipmentTypes' => EquipmentType::active()->orderBy('name')->get(),
            'statuses' => EquipmentStatus::values(),
            'clients' => Client::orderBy('company_name')->orderBy('first_name')->get(),
            'definitions' => $definitions,
        ]);
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        $service->update(
            $equipment,
            collect($request->validated())->except('attributes')->toArray(),
            $request->validated()['attributes'] ?? [],
            $request->user(),
        );

        return redirect()->route('equipment.show', $equipment)
            ->with('success', 'Equipo actualizado correctamente.');
    }

    public function changeStatus(ChangeEquipmentStatusRequest $request, Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        try {
            $service->changeStatus(
                $equipment,
                EquipmentStatus::from($request->validated()['status']),
                $request->validated()['reason'] ?? null,
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Estado del equipo actualizado.');
    }

    public function changeLocation(ChangeEquipmentLocationRequest $request, Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        try {
            $service->changeLocation(
                $equipment,
                $request->validated()['location_description'] ?? null,
                $request->validated()['reason'] ?? null,
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Ubicación actualizada.');
    }

    public function transferOwnership(Request $request, Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        $this->authorize('update', $equipment);

        $validated = $request->validate([
            'owner_client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $client = $validated['owner_client_id'] ? Client::find($validated['owner_client_id']) : null;

        $service->transferOwnership($equipment, $client, $validated['reason'] ?? null, $request->user());

        return back()->with('success', 'Propietario actualizado.');
    }

    public function rotateQr(Request $request, Equipment $equipment, EquipmentQrService $qrService): RedirectResponse
    {
        $this->authorize('update', $equipment);

        $qrService->rotate($equipment, $request->user());

        return back()->with('success', 'Token QR rotado correctamente.');
    }

    public function destroy(Request $request, Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        $this->authorize('delete', $equipment);

        $service->remove($equipment, 'Baja manual', $request->user());

        return redirect()->route('equipment.index')
            ->with('success', 'Equipo retirado correctamente.');
    }

    public function restore(Request $request, Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        $this->authorize('restore', $equipment);

        $service->restore($equipment, $request->user());

        return redirect()->route('equipment.show', $equipment)
            ->with('success', 'Equipo restaurado.');
    }
}
