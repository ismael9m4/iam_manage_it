<?php

namespace App\Http\Controllers;

use App\Enums\FinancialMovementType;
use App\Http\Requests\AllocatePaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Models\PaymentMethod;
use App\Services\Finance\AllocationService;
use App\Services\Finance\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewPayment', FinancialMovement::class);

        $payments = FinancialMovement::query()
            ->where('type', FinancialMovementType::Payment->value)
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

        return view('finance.payments.index', compact('payments'));
    }

    public function create(): View
    {
        $this->authorize('createPayment', FinancialMovement::class);

        $clients = Client::orderBy('company_name')->orderBy('first_name')->get();
        $methods = PaymentMethod::where('active', true)->orderBy('name')->get();

        return view('finance.payments.create', compact('clients', 'methods'));
    }

    public function store(StorePaymentRequest $request, PaymentService $service): RedirectResponse
    {
        $client = Client::findOrFail($request->validated()['client_id']);

        $payment = $service->create(
            $client,
            (float) $request->validated()['amount'],
            $request->validated()['concept'],
            $request->validated(),
            $request->user(),
        );

        return redirect()->route('financial.statement', $client)
            ->with('success', 'Pago registrado correctamente.');
    }

    /**
     * Asigna un pago (crédito) a un cargo.
     */
    public function allocate(AllocatePaymentRequest $request, AllocationService $service): RedirectResponse
    {
        $charge = FinancialMovement::findOrFail($request->validated()['charge_movement_id']);
        $source = FinancialMovement::findOrFail($request->validated()['source_movement_id']);

        try {
            $allocation = $service->allocate(
                $source,
                $charge,
                (float) $request->validated()['amount'],
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pago asignado al cargo correctamente.');
    }
}
