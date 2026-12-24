<?php

namespace App\Http\Controllers;

use App\Enums\RefundReasonCategory;
use App\Http\Requests\RefundActionRequest;
use App\Http\Requests\StoreRefundRequest;
use App\Models\Client;
use App\Models\Refund;
use App\Services\Finance\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('view', Refund::class);

        $refunds = Refund::query()
            ->with('client')
            ->when($request->query('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($request->query('q'), function ($query, $q) {
                $query->whereHas('client', function ($cq) use ($q) {
                    $cq->where('company_name', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('finance.refunds.index', compact('refunds'));
    }

    public function create(): View
    {
        $this->authorize('create', Refund::class);

        $clients = Client::orderBy('company_name')->orderBy('first_name')->get();

        return view('finance.refunds.create', compact('clients'));
    }

    public function store(StoreRefundRequest $request, RefundService $service): RedirectResponse
    {
        $client = Client::findOrFail($request->validated()['client_id']);

        $refund = $service->create(
            $client,
            (float) $request->validated()['amount'],
            RefundReasonCategory::from($request->validated()['reason_category']),
            $request->validated()['reason'],
            $request->user(),
        );

        return redirect()->route('financial.refunds.index')
            ->with('success', 'Reintegro solicitado correctamente.');
    }

    public function approve(Refund $refund, RefundService $service): RedirectResponse
    {
        $this->authorize('approve', $refund);

        try {
            $service->approve($refund, auth()->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Reintegro aprobado.');
    }

    public function reject(RefundActionRequest $request, Refund $refund, RefundService $service): RedirectResponse
    {
        $this->authorize('reject', $refund);

        try {
            $service->reject($refund, $request->validated()['reason'] ?? 'Sin motivo', auth()->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Reintegro rechazado.');
    }

    public function cancel(RefundActionRequest $request, Refund $refund, RefundService $service): RedirectResponse
    {
        $this->authorize('cancel', $refund);

        try {
            $service->cancel($refund, $request->validated()['reason'] ?? 'Sin motivo', auth()->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Reintegro cancelado.');
    }

    public function execute(Refund $refund, RefundService $service): RedirectResponse
    {
        $this->authorize('execute', $refund);

        try {
            $service->execute($refund, auth()->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('financial.refunds.index')
            ->with('success', 'Reintegro ejecutado correctamente.');
    }
}
