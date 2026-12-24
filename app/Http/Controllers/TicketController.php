<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Requests\AssignTicketRequest;
use App\Http\Requests\ChangeTicketStatusRequest;
use App\Http\Requests\ConvertTicketToServiceRequest;
use App\Http\Requests\StoreTicketCommentRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Helpdesk\TicketService;
use App\Services\ServiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): View
    {
        $query = $this->tickets->visibleQuery($request->user());

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('q')) {
            $like = '%'.$request->string('q')->toString().'%';
            $query->where(fn ($q) => $q->where('number', 'like', $like)->orWhere('subject', 'like', $like));
        }

        $tickets = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $statuses = TicketStatus::cases();

        return view('tickets.index', compact('tickets', 'statuses'));
    }

    public function create(): View
    {
        return view('tickets.create', [
            'clients' => Client::orderBy('id')->get(['id', 'first_name', 'last_name', 'company_name']),
            'equipment' => Equipment::orderBy('internal_code')->get(['id', 'internal_code']),
            'sites' => Site::where('active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->create($request->validated(), $request->user());

        if ($request->filled('responsible_user_id')) {
            $responsible = User::findOrFail((int) $request->input('responsible_user_id'));
            if ($request->user()->can('assign', $ticket)) {
                $this->tickets->assign($ticket, $responsible, $request->user());
            }
        }

        return redirect()->route('tickets.show', $ticket)->with('success', 'Ticket creado correctamente.');
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load(['client', 'site', 'equipment.equipmentType', 'service', 'events.user', 'currentAssignment.user', 'assignments.user']);
        $commentQuery = $ticket->comments()->with('user');
        if ($request->user()->isTechnician()) {
            $commentQuery->where('is_internal', false);
        }

        return view('tickets.show', [
            'ticket' => $ticket,
            'comments' => $commentQuery->orderBy('id')->get(),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Ticket $ticket): View
    {
        $this->authorize('update', $ticket);

        return view('tickets.edit', compact('ticket'));
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->update($ticket, $request->validated(), $request->user());

        return redirect()->route('tickets.show', $ticket)->with('success', 'Ticket actualizado.');
    }

    public function assign(AssignTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->assign($ticket, User::findOrFail((int) $request->input('user_id')), $request->user(), $request->input('reason'));

        return redirect()->route('tickets.show', $ticket)->with('success', 'Responsable asignado.');
    }

    public function status(ChangeTicketStatusRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->changeStatus(
            $ticket,
            TicketStatus::from($request->input('status')),
            $request->user(),
            $request->input('note')
        );

        return redirect()->route('tickets.show', $ticket)->with('success', 'Estado actualizado.');
    }

    public function comment(StoreTicketCommentRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->addComment(
            $ticket,
            $request->input('body'),
            (bool) $request->boolean('is_internal'),
            $request->user()
        );

        return redirect()->route('tickets.show', $ticket)->with('success', 'Comentario agregado.');
    }

    public function convertToService(ConvertTicketToServiceRequest $request, Ticket $ticket, ServiceService $services): RedirectResponse
    {
        $service = $this->tickets->convertToService($ticket, $request->validated('service_type'), $request->user(), $services);

        return redirect()->route('tickets.show', $ticket)->with('success', "Orden de mantenimiento {$service->number} creada.");
    }
}
