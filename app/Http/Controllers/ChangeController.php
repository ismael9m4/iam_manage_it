<?php

namespace App\Http\Controllers;

use App\Enums\ChangeStatus;
use App\Http\Requests\DecideChangeRequestRequest;
use App\Http\Requests\StoreChangeRequestRequest;
use App\Models\ChangeRequest;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\ServiceRequest;
use App\Models\Site;
use App\Models\Ticket;
use App\Services\Helpdesk\ChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChangeController extends Controller
{
    public function __construct(private readonly ChangeService $changes) {}

    public function index(Request $request): View
    {
        $query = ChangeRequest::with(['client', 'site', 'equipment', 'requester']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('risk')) {
            $query->where('risk', $request->string('risk')->toString());
        }

        return view('changes.index', [
            'changes' => $query->orderByDesc('id')->paginate(15)->withQueryString(),
            'statuses' => ChangeStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('changes.create', [
            'tickets' => Ticket::orderByDesc('id')->limit(200)->get(['id', 'number', 'subject']),
            'requests' => ServiceRequest::orderByDesc('id')->limit(200)->get(['id', 'number', 'type']),
            'clients' => Client::orderBy('id')->get(['id', 'first_name', 'last_name', 'company_name']),
            'sites' => Site::where('active', true)->orderBy('name')->get(['id', 'name']),
            'equipment' => Equipment::orderBy('internal_code')->get(['id', 'internal_code']),
        ]);
    }

    public function store(StoreChangeRequestRequest $request): RedirectResponse
    {
        $change = $this->changes->create($request->validated(), $request->user());

        return redirect()->route('changes.show', $change)->with('success', 'Cambio registrado.');
    }

    public function show(ChangeRequest $change): View
    {
        $this->authorize('view', $change);

        return view('changes.show', ['change' => $change->load(['client', 'site', 'equipment', 'ticket', 'request', 'requester', 'approver'])]);
    }

    public function decide(DecideChangeRequestRequest $request, ChangeRequest $change): RedirectResponse
    {
        $this->changes->decide(
            $change,
            ChangeStatus::from($request->input('status')),
            $request->user(),
            $request->input('reason')
        );

        return redirect()->route('changes.show', $change)->with('success', 'Cambio actualizado.');
    }

    public function implement(Request $request, ChangeRequest $change): RedirectResponse
    {
        $this->authorize('implement', $change);
        $this->changes->implement($change, $request->user());

        return redirect()->route('changes.show', $change)->with('success', 'Cambio implementado.');
    }
}
