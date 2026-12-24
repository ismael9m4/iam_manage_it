<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEquipmentTypeRequest;
use App\Http\Requests\UpdateEquipmentTypeRequest;
use App\Models\EquipmentType;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipmentTypeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', EquipmentType::class);

        $equipmentTypes = EquipmentType::query()
            ->when($request->query('q'), function ($query, $q) {
                $query->where('name', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('equipment_types.index', compact('equipmentTypes'));
    }

    public function create(): View
    {
        $this->authorize('create', EquipmentType::class);

        return view('equipment_types.create');
    }

    public function store(StoreEquipmentTypeRequest $request): RedirectResponse
    {
        $equipmentType = EquipmentType::create($request->validated());

        AuditLogger::log(
            action: 'affiliations.equipment_type.created',
            module: 'affiliations',
            subject: $equipmentType,
            valuesAfter: $equipmentType->getAttributes(),
            reason: 'Alta de tipo de equipo',
            request: $request,
        );

        return redirect()->route('affiliations.equipment-types.index')
            ->with('success', 'Tipo de equipo creado correctamente.');
    }

    public function edit(EquipmentType $equipmentType): View
    {
        $this->authorize('update', $equipmentType);

        return view('equipment_types.edit', compact('equipmentType'));
    }

    public function update(UpdateEquipmentTypeRequest $request, EquipmentType $equipmentType): RedirectResponse
    {
        $old = $equipmentType->getAttributes();

        $equipmentType->update($request->validated());

        AuditLogger::log(
            action: 'affiliations.equipment_type.updated',
            module: 'affiliations',
            subject: $equipmentType,
            valuesBefore: $old,
            valuesAfter: $equipmentType->getAttributes(),
            reason: 'Modificación de tipo de equipo',
            request: $request,
        );

        return redirect()->route('affiliations.equipment-types.index')
            ->with('success', 'Tipo de equipo actualizado correctamente.');
    }

    public function destroy(Request $request, EquipmentType $equipmentType): RedirectResponse
    {
        $this->authorize('delete', $equipmentType);

        // POST-F9 #5: además de plan_items (cobertura histórica de planes), el tipo no
        // puede eliminarse si hay equipos fisicos (FK restrict) ni definiciones ATS
        // (cascadearian datos de atributos dinámicos). Alternativa coherente: active=false.
        if ($equipmentType->planItems()->exists()) {
            return back()->with('error', 'No se puede eliminar un tipo de equipo en uso por planes. Desactívelo con "active = false".');
        }

        if ($equipmentType->equipment()->exists()) {
            return back()->with('error', 'No se puede eliminar un tipo de equipo con equipos registrados. Desactívelo con "active = false".');
        }

        if ($equipmentType->attributeDefinitions()->exists()) {
            return back()->with('error', 'No se puede eliminar un tipo de equipo con atributos definidos (ATS). Desactívelo con "active = false".');
        }

        $attributes = $equipmentType->getAttributes();
        $equipmentType->delete();

        AuditLogger::log(
            action: 'affiliations.equipment_type.deleted',
            module: 'affiliations',
            subject: $equipmentType,
            valuesBefore: $attributes,
            reason: 'Baja de tipo de equipo',
            request: $request,
        );

        return redirect()->route('affiliations.equipment-types.index')
            ->with('success', 'Tipo de equipo eliminado correctamente.');
    }
}
