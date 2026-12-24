<?php

namespace App\Http\Controllers;

use App\Http\Requests\CloseCaseRequest;
use App\Http\Requests\LinkCaseTicketRequest;
use App\Http\Requests\StoreCaseRequest;
use App\Models\Client;
use App\Models\TechnicalCase;
use App\Models\Ticket;
use App\Services\Helpdesk\CaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** El módulo Cases deja de ser scaffold (Fase 10). */
class TechnicalCaseController extends Controller
{
    public function index(Request $request): View
    {
        $query = TechnicalCase::with('client');

        // Coherente con TechnicalCasePolicy::view: el técnico sólo ve casos en los
        // que participó o con un ticket asignado vigente a su usuario.
        if ($request->user()->isTechnician()) {
            $userId = $request->user()->id;
            $query->where(function ($q) use ($userId) {
                $q->whereHas('events', fn ($events) => $events->where('user_id', $userId))
                    ->orWhereHas('tickets', fn ($tickets) => $tickets
                        ->whereHas('assignments', fn ($assignments) => $assignments
                            ->whereNull('unassigned_at')
                            ->where('user_id', $userId)));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('cases.index', ['cases' => $query->orderByDesc('id')->paginate(15)->withQueryString()]);
    }

    public function create(): View
    {
        return view('cases.create', ['clients' => Client::orderBy('id')->get(['id', 'first_name', 'last_name', 'company_name'])]);
    }

    public function store(StoreCaseRequest $request, CaseService $cases): RedirectResponse
    {
        $case = $cases->create($request->validated(), $request->user());

        return redirect()->route('cases.show', $case)->with('success', 'Caso creado.');
    }

    public function linkTicket(LinkCaseTicketRequest $request, TechnicalCase $case, CaseService $cases): RedirectResponse
    {
        $ticket = Ticket::where('number', strtoupper($request->validated('ticket_number')))->firstOrFail();
        $this->authorize('view', $ticket);
        $cases->attachTicket($case, $ticket, $request->user());

        return redirect()->route('cases.show', $case)->with('success', 'Ticket vinculado al caso.');
    }

    public function close(CloseCaseRequest $request, TechnicalCase $case, CaseService $cases): RedirectResponse
    {
        $cases->close($case, $request->validated('resolution_summary'), $request->user());

        return redirect()->route('cases.show', $case)->with('success', 'Caso cerrado.');
    }

    public function show(TechnicalCase $case): View
    {
        $this->authorize('view', $case);

        return view('cases.show', ['case' => $case->load(['client', 'events.user', 'tickets.service', 'equipment'])]);
    }
}
