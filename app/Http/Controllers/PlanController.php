<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Models\EquipmentType;
use App\Models\Plan;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Plan::class);

        $plans = Plan::query()
            ->with('items.equipmentType')
            ->when($request->query('q'), function ($query, $q) {
                $query->where('name', 'like', "%{$q}%");
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('plans.index', compact('plans'));
    }

    public function create(): View
    {
        $this->authorize('create', Plan::class);

        $equipmentTypes = EquipmentType::where('active', true)->orderBy('name')->get();

        return view('plans.create', compact('equipmentTypes'));
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $items = $data['items'] ?? [];
        unset($data['items']);

        $plan = DB::transaction(function () use ($data, $items) {
            $plan = Plan::create($data);
            $this->syncItems($plan, $items);

            return $plan;
        });

        AuditLogger::log(
            action: 'affiliations.plan.created',
            module: 'affiliations',
            subject: $plan,
            valuesAfter: $plan->getAttributes(),
            reason: 'Alta de plan',
            request: $request,
        );

        return redirect()->route('affiliations.plans.show', $plan)
            ->with('success', 'Plan creado correctamente.');
    }

    public function show(Plan $plan): View
    {
        $this->authorize('view', $plan);

        $plan->load('items.equipmentType', 'affiliations.client');

        return view('plans.show', compact('plan'));
    }

    public function edit(Plan $plan): View
    {
        $this->authorize('update', $plan);

        $plan->load('items');
        $equipmentTypes = EquipmentType::where('active', true)->orderBy('name')->get();

        return view('plans.edit', compact('plan', 'equipmentTypes'));
    }

    public function update(UpdatePlanRequest $request, Plan $plan): RedirectResponse
    {
        $old = $plan->getAttributes();
        $data = $request->validated();
        $items = $data['items'] ?? [];
        unset($data['items']);

        DB::transaction(function () use ($plan, $data, $items) {
            $plan->update($data);
            $this->syncItems($plan, $items);
        });

        AuditLogger::log(
            action: 'affiliations.plan.updated',
            module: 'affiliations',
            subject: $plan,
            valuesBefore: $old,
            valuesAfter: $plan->getAttributes(),
            reason: 'Modificación de plan',
            request: $request,
        );

        return redirect()->route('affiliations.plans.show', $plan)
            ->with('success', 'Plan actualizado correctamente.');
    }

    public function destroy(Request $request, Plan $plan): RedirectResponse
    {
        $this->authorize('delete', $plan);

        $attributes = $plan->getAttributes();

        try {
            DB::transaction(function () use ($plan) {
                $plan->delete();
            });
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        AuditLogger::log(
            action: 'affiliations.plan.deleted',
            module: 'affiliations',
            subject: $plan,
            valuesBefore: $attributes,
            reason: 'Baja de plan',
            request: $request,
        );

        return redirect()->route('affiliations.plans.index')
            ->with('success', 'Plan eliminado correctamente.');
    }

    /**
     * @param  array<int, array<string, int>>  $items
     */
    protected function syncItems(Plan $plan, array $items): void
    {
        $plan->items()->delete();

        foreach ($items as $item) {
            $plan->items()->create([
                'equipment_type_id' => $item['equipment_type_id'],
                'quantity' => $item['quantity'],
            ]);
        }
    }
}
