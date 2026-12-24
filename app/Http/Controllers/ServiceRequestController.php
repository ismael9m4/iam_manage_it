<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\DecideRequestRequest;
use App\Http\Requests\StoreServiceRequestRequest;
use App\Models\Client;
use App\Models\ServiceRequest;
use App\Models\Site;
use App\Models\Ticket;
use App\Services\Helpdesk\RequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    public function __construct(private readonly RequestService $requests) {}

    public function index(Request $request): View
    {
        $query = ServiceRequest::with(['client', 'site', 'requester']);

        // Coherente con ServiceRequestPolicy::view: el técnico sólo ve lo que solicitó.
        if ($request->user()->isTechnician()) {
            $query->where('requested_by', $request->user()->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('requests.index', [
            'requests' => $query->orderByDesc('id')->paginate(15)->withQueryString(),
            'statuses' => RequestStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('requests.create', [
            'tickets' => Ticket::orderByDesc('id')->limit(200)->get(['id', 'number', 'subject']),
            'clients' => Client::orderBy('id')->get(['id', 'first_name', 'last_name', 'company_name']),
            'sites' => Site::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreServiceRequestRequest $request): RedirectResponse
    {
        $model = $this->requests->create($request->validated(), $request->user());

        return redirect()->route('requests.show', $model)->with('success', 'Solicitud creada.');
    }

    public function show(ServiceRequest $service_request): View
    {
        $this->authorize('view', $service_request);

        return view('requests.show', ['request' => $service_request->load(['client', 'site', 'ticket', 'requester', 'approver'])]);
    }

    public function decide(DecideRequestRequest $request, ServiceRequest $service_request): RedirectResponse
    {
        $this->requests->decide(
            $service_request,
            RequestStatus::from($request->input('status')),
            $request->user(),
            $request->input('reason')
        );

        return redirect()->route('requests.show', $service_request)->with('success', 'Solicitud actualizada.');
    }

    public function implement(Request $request, ServiceRequest $service_request): RedirectResponse
    {
        $this->authorize('implement', $service_request);
        $this->requests->implement($service_request, $request->user());

        return redirect()->route('requests.show', $service_request)->with('success', 'Solicitud implementada.');
    }
}
