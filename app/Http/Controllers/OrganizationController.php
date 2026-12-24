<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationRequest;
use App\Models\Organization;
use App\Services\OrganizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * POST-F9 #4: CRUD mínimo de Organizaciones (multiempresa D009/D024).
 * El destroy se protege a nivel de servicio (organizaciones con usuarios no
 * se eliminan). El alta/baja de la organización activa (Branding) queda
 * administrada con el flag active.
 */
class OrganizationController extends Controller
{
    public function __construct(protected OrganizationService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Organization::class);

        $organizations = Organization::query()
            ->withCount('users')
            ->when($request->query('q'), function ($query, $q) {
                $query->where(function ($q2) use ($q) {
                    $q2->where('name', 'like', "%{$q}%")
                        ->orWhere('trade_name', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('organizations.index', compact('organizations'));
    }

    public function create(): View
    {
        $this->authorize('create', Organization::class);

        return view('organizations.create');
    }

    public function store(StoreOrganizationRequest $request): RedirectResponse
    {
        $organization = $this->service->create($request->validated(), $request->user());

        return redirect()->route('organizations.show', $organization)
            ->with('success', 'Organización creada correctamente.');
    }

    public function show(Organization $organization): View
    {
        $this->authorize('view', $organization);

        $organization->loadCount('users');

        return view('organizations.show', compact('organization'));
    }

    public function edit(Organization $organization): View
    {
        $this->authorize('update', $organization);

        return view('organizations.edit', compact('organization'));
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization): RedirectResponse
    {
        $this->service->update($organization, $request->validated(), $request->user());

        return redirect()->route('organizations.show', $organization)
            ->with('success', 'Organización actualizada correctamente.');
    }

    public function destroy(Request $request, Organization $organization): RedirectResponse
    {
        $this->authorize('delete', $organization);

        try {
            $this->service->destroy($organization, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('organizations.index')
            ->with('success', 'Organización eliminada correctamente.');
    }
}
