<?php

namespace App\Http\Controllers;

use App\Enums\ServiceStatus;
use App\Http\Requests\AssignServiceRequest;
use App\Http\Requests\ChangeServiceStatusRequest;
use App\Http\Requests\ReassignServiceRequest;
use App\Http\Requests\ScheduleServiceRequest;
use App\Http\Requests\StoreServiceRequest;
use App\Http\Requests\UpdateServiceRequest;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Service;
use App\Models\Specialist;
use App\Services\ServiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Service::class);

        $services = Service::query()
            ->with(['client', 'currentAssignment.specialist'])
            ->status($request->query('status'))
            ->forClient($request->query('client_id'))
            ->search($request->query('q'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('services.index', [
            'services' => $services,
            'statuses' => ServiceStatus::values(),
            'clients' => Client::orderBy('company_name')->orderBy('last_name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Service::class);

        // Alta completa (#10): el campo de especialista sólo se ofrece a quien
        // puede asignar; el backend vuelve a validarlo (no se confía en la UI).
        $canAssign = $request->user()->hasPermissionTo('services.assign');

        return view('services.create', [
            'clients' => Client::orderBy('company_name')->orderBy('last_name')->get(),
            'equipment' => Equipment::with('ownerClient')->latest()->get(),
            'canAssign' => $canAssign,
            'specialists' => $canAssign
                ? Specialist::active()->orderBy('last_name')->get()
                : collect(),
        ]);
    }

    public function store(StoreServiceRequest $request, ServiceService $service): RedirectResponse
    {
        $validated = $request->validated();
        $specialistId = $validated['specialist_id'] ?? null;
        $data = collect($validated)->except(['equipment_ids', 'specialist_id'])->toArray();
        $specialist = $specialistId ? Specialist::find($specialistId) : null;

        try {
            $created = $service->create(
                $data,
                $validated['equipment_ids'] ?? [],
                $request->user(),
                $specialist,
            );
        } catch (\LogicException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('services.show', $created)
            ->with('success', 'Servicio registrado correctamente.');
    }

    public function show(Service $service): View
    {
        $this->authorize('view', $service);

        $service->load([
            'client', 'affiliation', 'equipment', 'currentAssignment.specialist',
            'assignments.specialist', 'events.user', 'actions.technicalAction', 'appointments',
        ]);

        return view('services.show', [
            'service' => $service,
            'specialists' => Specialist::active()->orderBy('last_name')->get(),
        ]);
    }

    public function edit(Request $request, Service $service): View
    {
        $this->authorize('update', $service);

        $service->load(['equipment', 'client']);

        return view('services.edit', [
            'service' => $service,
            // Auditoría #10: el técnico propietario sólo edita `observations`.
            'fullEdit' => ! $request->user()->isTechnician(),
            'clients' => Client::orderBy('company_name')->orderBy('last_name')->get(),
            'equipment' => Equipment::with('ownerClient')->latest()->get(),
        ]);
    }

    public function update(UpdateServiceRequest $request, Service $service, ServiceService $serviceService): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        // Auditoría #10: ownership D019 — el técnico sólo puede modificar
        // `observations`; los demás campos jamás llegan al modelo.
        $technicianEdit = $user->isTechnician();
        $data = $technicianEdit
            ? Arr::only($validated, ['observations'])
            : collect($validated)->except(['equipment_ids'])->toArray();
        $equipmentIds = $technicianEdit ? null : ($validated['equipment_ids'] ?? null);

        try {
            $serviceService->update($service, $data, $equipmentIds, $user);
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('services.show', $service)->with('success', 'Servicio actualizado.');
    }

    public function schedule(ScheduleServiceRequest $request, Service $service, ServiceService $serviceService): RedirectResponse
    {
        try {
            $serviceService->schedule($service, $request->validated(), $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('services.show', $service)->with('success', 'Servicio programado.');
    }

    public function assign(AssignServiceRequest $request, Service $service, ServiceService $serviceService): RedirectResponse
    {
        try {
            $specialist = Specialist::findOrFail($request->validated('specialist_id'));
            $serviceService->assign($service, $specialist, $request->user(), $request->validated('reason'));
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('services.show', $service)->with('success', 'Especialista asignado.');
    }

    public function reassign(ReassignServiceRequest $request, Service $service, ServiceService $serviceService): RedirectResponse
    {
        try {
            $specialist = Specialist::findOrFail($request->validated('specialist_id'));
            $serviceService->reassign($service, $specialist, $request->user(), $request->validated('reason'));
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('services.show', $service)->with('success', 'Especialista reasignado.');
    }

    public function changeStatus(ChangeServiceStatusRequest $request, Service $service, ServiceService $serviceService): RedirectResponse
    {
        try {
            $serviceService->changeStatus(
                $service,
                ServiceStatus::from($request->validated('status')),
                collect($request->validated())->except('status')->toArray(),
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('services.show', $service)->with('success', 'Estado del servicio actualizado.');
    }
}
