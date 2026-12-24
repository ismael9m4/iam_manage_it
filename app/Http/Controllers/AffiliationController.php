<?php

namespace App\Http\Controllers;

use App\Enums\AffiliationStatus;
use App\Http\Requests\ChangeAffiliationStatusRequest;
use App\Http\Requests\StoreAffiliationRequest;
use App\Http\Requests\UpdateAffiliationRequest;
use App\Models\Affiliation;
use App\Models\Client;
use App\Models\Plan;
use App\Services\AffiliationCoverage;
use App\Services\AffiliationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AffiliationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Affiliation::class);

        $affiliations = Affiliation::query()
            ->with(['client', 'plan'])
            ->when($request->query('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($request->query('q'), function ($query, $q) {
                $query->whereHas('client', function ($clientQuery) use ($q) {
                    $clientQuery->where('company_name', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%");
                })->orWhereHas('plan', function ($planQuery) use ($q) {
                    $planQuery->where('name', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('affiliations.index', compact('affiliations'));
    }

    public function create(): View
    {
        $this->authorize('create', Affiliation::class);

        $clients = Client::with('contacts')->orderBy('company_name')->orderBy('first_name')->get();
        $plans = Plan::where('active', true)->with('items.equipmentType')->orderBy('name')->get();

        return view('affiliations.create', compact('clients', 'plans'));
    }

    public function store(StoreAffiliationRequest $request, AffiliationService $service): RedirectResponse
    {
        $client = Client::findOrFail($request->validated()['client_id']);
        $plan = Plan::findOrFail($request->validated()['plan_id']);

        $affiliation = $service->create($client, $plan, $request->validated(), $request->user());

        return redirect()->route('affiliations.show', $affiliation)
            ->with('success', 'Afiliación creada correctamente.');
    }

    public function show(Affiliation $affiliation, AffiliationCoverage $coverage): View
    {
        $this->authorize('view', $affiliation);

        $affiliation->load([
            'client.contacts',
            'plan.items.equipmentType',
            'statusHistory.user',
        ]);

        // Equipos cubribles provienen de Fase 3 (dominio Equipment); por ahora sin inventario.
        $coverageData = $coverage->analyze($affiliation->plan, []);

        return view('affiliations.show', compact('affiliation', 'coverageData'));
    }

    public function changeStatus(
        ChangeAffiliationStatusRequest $request,
        AffiliationService $service,
        Affiliation $affiliation,
    ): RedirectResponse {
        $to = AffiliationStatus::from($request->validated()['to_status']);

        try {
            $service->changeStatus(
                $affiliation,
                $to,
                $request->validated()['reason'] ?? null,
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', 'Transición de estado no permitida.');
        }

        return back()->with('success', 'Estado de afiliación actualizado.');
    }

    public function edit(Affiliation $affiliation, AffiliationCoverage $coverage): View
    {
        $this->authorize('update', $affiliation);

        $affiliation->load(['client', 'plan.items.equipmentType', 'statusHistory.user']);
        $coverageData = $coverage->analyze($affiliation->plan, []);

        return view('affiliations.edit', compact('affiliation', 'coverageData'));
    }

    public function update(
        UpdateAffiliationRequest $request,
        AffiliationService $service,
        Affiliation $affiliation,
    ): RedirectResponse {
        try {
            $service->update($affiliation, $request->validated(), $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('affiliations.show', $affiliation)
            ->with('success', 'Afiliación actualizada correctamente.');
    }

    public function destroy(
        Request $request,
        AffiliationService $service,
        Affiliation $affiliation,
    ): RedirectResponse {
        $this->authorize('delete', $affiliation);

        try {
            $service->destroy($affiliation, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Afiliación dada de baja (cancelada).');
    }
}
