<?php

namespace App\Http\Controllers;

use App\Enums\BudgetStatus;
use App\Http\Requests\ApproveBudgetRequest;
use App\Http\Requests\ConvertBudgetRequest;
use App\Http\Requests\RejectBudgetRequest;
use App\Http\Requests\SendBudgetRequest;
use App\Http\Requests\StoreBudgetRequest;
use App\Http\Requests\UpdateBudgetRequest;
use App\Models\Budget;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Service;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Services\BudgetPdfService;
use App\Services\BudgetService;
use App\Support\Branding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Budget::class);

        $budgets = Budget::query()
            ->with(['client'])
            ->status($request->query('status'))
            ->forClient($request->query('client_id'))
            ->search($request->query('q'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('budgets.index', [
            'budgets' => $budgets,
            'statuses' => BudgetStatus::values(),
            'clients' => Client::orderBy('company_name')->orderBy('last_name')->get(),
            'filters' => [
                'status' => $request->query('status'),
                'client_id' => $request->query('client_id'),
                'q' => $request->query('q'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Budget::class);

        return view('budgets.create', $this->formData());
    }

    public function store(StoreBudgetRequest $request, BudgetService $service): RedirectResponse
    {
        try {
            $budget = $service->create(
                collect($request->validated())->except(['items'])->toArray(),
                $request->validated('items'),
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('budgets.show', $budget)->with('success', 'Presupuesto '.$budget->number.' registrado.');
    }

    public function show(Budget $budget): View
    {
        $this->authorize('view', $budget);

        $budget->load([
            'client', 'equipment', 'service',
            'items.equipment', 'statusHistory.user', 'approvedBy', 'convertedService',
        ]);

        return view('budgets.show', [
            'budget' => $budget,
            // Organización activa: reutiliza el mecanismo existente (Support\Branding).
            'organization' => Branding::organization(),
        ]);
    }

    public function edit(Budget $budget): View|RedirectResponse
    {
        $this->authorize('update', $budget);

        if (! $budget->isEditable()) {
            return redirect()->route('budgets.show', $budget)
                ->with('error', 'Solo los presupuestos en borrador pueden editarse.');
        }

        $budget->load(['client', 'items']);

        return view('budgets.edit', $this->formData() + ['budget' => $budget]);
    }

    public function update(UpdateBudgetRequest $request, Budget $budget, BudgetService $service): RedirectResponse
    {
        try {
            $budget = $service->update(
                $budget,
                collect($request->validated())->except(['items'])->toArray(),
                $request->validated('items') ?? [],
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('budgets.show', $budget)->with('success', 'Presupuesto actualizado.');
    }

    /**
     * Exportación PDF real del presupuesto (Dompdf, infra existente).
     * Permiso: budgets.view (mismo que ver el detalle en pantalla).
     */
    public function pdf(Budget $budget, BudgetPdfService $pdf): Response
    {
        $this->authorize('view', $budget);

        $budget->load(['client', 'items.equipment']);

        return response($pdf->render($budget), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf->filename($budget).'"',
        ]);
    }

    public function destroy(Request $request, Budget $budget, BudgetService $service): RedirectResponse
    {
        $this->authorize('delete', $budget);

        try {
            $service->delete($budget, $request->user() ?? null);
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('budgets.index')->with('success', 'Presupuesto eliminado.');
    }

    public function send(SendBudgetRequest $request, Budget $budget, BudgetService $service): RedirectResponse
    {
        try {
            $service->send($budget, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Presupuesto enviado.');
    }

    public function approve(ApproveBudgetRequest $request, Budget $budget, BudgetService $service): RedirectResponse
    {
        try {
            $service->approve($budget, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Presupuesto aprobado.');
    }

    public function reject(RejectBudgetRequest $request, Budget $budget, BudgetService $service): RedirectResponse
    {
        try {
            $service->reject($budget, $request->validated('reason'), $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Presupuesto rechazado.');
    }

    public function convert(ConvertBudgetRequest $request, Budget $budget, BudgetService $service): RedirectResponse
    {
        try {
            $budget = $service->convert($budget, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('budgets.show', $budget)->with('success', 'Presupuesto convertido en servicio.');
    }

    private function formData(): array
    {
        return [
            // Destinatario: catálogo de clientes para búsqueda + texto libre (D066).
            'clients' => $this->clientOptions(),
            'equipment' => Equipment::with('ownerClient')->latest()->get()
                ->reject(fn ($equipment) => (bool) $equipment->status?->isTerminal()),
            'services' => Service::latest()->get(),
            'spareParts' => SparePart::with('supplier')->active()->orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ];
    }

    /**
     * Opciones de cliente para el buscador del formulario (id + etiqueta legible).
     * El presupuesto también admite texto libre (D066), por eso no se exige cliente.
     */
    private function clientOptions()
    {
        // Sin `select()` restringido: displayName() necesita company_name, trade_name,
        // first_name y last_name según el tipo de cliente.
        return Client::query()
            ->orderBy('company_name')
            ->orderBy('last_name')
            ->get()
            ->map(fn (Client $client) => [
                'id' => $client->id,
                'label' => $client->displayName(),
            ])
            ->values();
    }
}
