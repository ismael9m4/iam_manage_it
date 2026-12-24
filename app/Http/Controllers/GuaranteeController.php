<?php

namespace App\Http\Controllers;

use App\Models\Guarantee;
use App\Models\Service;
use App\Services\GuaranteeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Garantías de servicios (#54–#58): permisos guarantees.view/create/annul.
 * La creación exige servicio FINALIZADO (§GuaranteeService.create).
 */
class GuaranteeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Guarantee::class);

        $guarantees = Guarantee::query()
            ->with('service', 'equipment', 'client')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20);

        return view('guarantees.index', ['guarantees' => $guarantees]);
    }

    public function store(Request $request, Service $service, GuaranteeService $guaranteeService): RedirectResponse
    {
        $this->authorize('create', Guarantee::class);

        $data = $request->validate(GuaranteeService::rules());

        $guarantee = $guaranteeService->create(
            $service,
            (int) $data['period_value'],
            $data['period_unit'],
            $request->user(),
            $request,
        );

        return redirect()->route('guarantees.show', $guarantee)
            ->with('success', 'Garantía otorgada correctamente.');
    }

    public function show(Guarantee $guarantee): View
    {
        $this->authorize('view', $guarantee);

        $guarantee->load('service', 'equipment', 'client', 'annulledBy');

        return view('guarantees.show', ['guarantee' => $guarantee]);
    }

    public function annul(Request $request, Guarantee $guarantee, GuaranteeService $guaranteeService): RedirectResponse
    {
        $this->authorize('annul', $guarantee);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $guaranteeService->annul($guarantee, $data['reason'], $request->user(), $request);

        return redirect()->route('guarantees.show', $guarantee)
            ->with('success', 'Garantía anulada correctamente.');
    }
}
