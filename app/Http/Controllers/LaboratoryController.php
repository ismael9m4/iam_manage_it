<?php

namespace App\Http\Controllers;

use App\Enums\LaboratoryEntryStatus;
use App\Http\Requests\CancelLaboratoryEntryRequest;
use App\Http\Requests\ChangeLaboratoryStatusRequest;
use App\Http\Requests\CloseLaboratoryEgressRequest;
use App\Http\Requests\StoreLaboratoryEntryRequest;
use App\Http\Requests\UpdateLaboratoryEntryRequest;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\LaboratoryEntry;
use App\Models\Specialist;
use App\Services\LaboratoryEntryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaboratoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LaboratoryEntry::class);

        $entries = LaboratoryEntry::query()
            ->with(['client'])
            ->status($request->query('status'))
            ->forClient($request->query('client_id'))
            ->search($request->query('q'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('laboratory.index', [
            'entries' => $entries,
            'statuses' => LaboratoryEntryStatus::values(),
            'clients' => Client::orderBy('company_name')->orderBy('last_name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', LaboratoryEntry::class);

        return view('laboratory.create', [
            'clients' => Client::orderBy('company_name')->orderBy('last_name')->get(),
            'equipment' => $this->availableEquipment(),
        ]);
    }

    public function store(StoreLaboratoryEntryRequest $request, LaboratoryEntryService $service): RedirectResponse
    {
        try {
            $entry = $service->create(
                collect($request->validated())->except(['equipment'])->toArray(),
                $request->validated('equipment'),
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('laboratory.show', $entry)->with('success', 'Ingreso de laboratorio registrado.');
    }

    public function show(LaboratoryEntry $entry): View
    {
        $this->authorize('view', $entry);

        $entry->load([
            'client', 'entryEquipment.equipment', 'items',
            'statusHistory.user', 'receivedBy', 'exitTechnician',
        ]);

        return view('laboratory.show', [
            'entry' => $entry,
            'specialists' => Specialist::active()->orderBy('last_name')->get(),
        ]);
    }

    public function edit(LaboratoryEntry $entry): View
    {
        $this->authorize('update', $entry);

        $entry->load(['client', 'entryEquipment.equipment', 'items']);

        return view('laboratory.edit', [
            'entry' => $entry,
            'clients' => Client::orderBy('company_name')->orderBy('last_name')->get(),
            'equipment' => $this->availableEquipment(),
        ]);
    }

    public function update(UpdateLaboratoryEntryRequest $request, LaboratoryEntry $entry, LaboratoryEntryService $service): RedirectResponse
    {
        try {
            $entry = $service->update(
                $entry,
                collect($request->validated())->except(['equipment'])->toArray(),
                $request->validated('equipment') ?? null,
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('laboratory.show', $entry)->with('success', 'Ingreso de laboratorio actualizado.');
    }

    public function changeStatus(ChangeLaboratoryStatusRequest $request, LaboratoryEntry $entry, LaboratoryEntryService $service): RedirectResponse
    {
        try {
            $service->changeStatus(
                $entry,
                LaboratoryEntryStatus::from($request->validated('status')),
                collect($request->validated())->except('status')->toArray(),
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('laboratory.show', $entry)->with('success', 'Estado del ingreso actualizado.');
    }

    public function closeEgress(CloseLaboratoryEgressRequest $request, LaboratoryEntry $entry, LaboratoryEntryService $service): RedirectResponse
    {
        try {
            $service->closeEgress($entry, $request->validated(), $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('laboratory.show', $entry)->with('success', 'Egreso registrado. Ingreso cerrado.');
    }

    public function cancel(CancelLaboratoryEntryRequest $request, LaboratoryEntry $entry, LaboratoryEntryService $service): RedirectResponse
    {
        try {
            $service->cancel($entry, $request->validated('reason'), $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('laboratory.show', $entry)->with('success', 'Ingreso cancelado.');
    }

    public function printReceipt(Request $request, LaboratoryEntry $entry, LaboratoryEntryService $service): RedirectResponse
    {
        $this->authorize('update', $entry);

        $service->printReceipt($entry, $request->user());

        return back()->with('success', 'Comprobante marcado como impreso.');
    }

    /**
     * Equipos operativos disponibles para ingresar (excluye terminales).
     */
    private function availableEquipment()
    {
        return Equipment::with('ownerClient')
            ->latest()
            ->get()
            ->reject(fn ($equipment) => (bool) $equipment->status?->isTerminal());
    }
}
