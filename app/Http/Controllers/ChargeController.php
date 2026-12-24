<?php

namespace App\Http\Controllers;

use App\Enums\FinancialMovementType;
use App\Http\Requests\StoreChargeRequest;
use App\Models\Affiliation;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Services\Finance\ChargeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChargeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewCharge', FinancialMovement::class);

        $charges = FinancialMovement::query()
            ->where('type', FinancialMovementType::Charge->value)
            ->with('client')
            ->when($request->query('q'), function ($query, $q) {
                $query->whereHas('client', function ($cq) use ($q) {
                    $cq->where('company_name', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%");
                })->orWhere('concept', 'like', "%{$q}%");
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('finance.charges.index', compact('charges'));
    }

    public function create(): View
    {
        $this->authorize('createCharge', FinancialMovement::class);

        $clients = Client::orderBy('company_name')->orderBy('first_name')->get();
        $affiliations = Affiliation::with('client.plan')->where('status', 'active')->get();

        return view('finance.charges.create', compact('clients', 'affiliations'));
    }

    public function store(StoreChargeRequest $request, ChargeService $service): RedirectResponse
    {
        $client = Client::findOrFail($request->validated()['client_id']);

        $charge = $service->createManual(
            $client,
            (float) $request->validated()['amount'],
            $request->validated()['concept'],
            $request->validated(),
            $request->user(),
        );

        return redirect()->route('financial.statement', $client)
            ->with('success', 'Cargo registrado correctamente.');
    }
}
