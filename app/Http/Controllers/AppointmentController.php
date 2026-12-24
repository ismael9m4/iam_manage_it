<?php

namespace App\Http\Controllers;

use App\Http\Requests\AgendaIndexRequest;
use App\Http\Requests\RescheduleAppointmentRequest;
use App\Http\Requests\StoreAppointmentRequest;
use App\Models\AgendaVisibilityGrant;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\AgendaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(AgendaIndexRequest $request): View
    {
        $this->authorize('viewAny', Appointment::class);

        $user = $request->user();
        $agenda = app(AgendaService::class);

        $appointments = $agenda->agendaQuery($user, $request->validated('from'), $request->validated('to'))
            ->with(['service.client', 'service.currentAssignment.specialist'])
            ->orderBy('starts_at')
            ->paginate(20)
            ->withQueryString();

        return view('appointments.index', [
            'appointments' => $appointments,
            'globalAgenda' => $user->hasFullAgendaAccess(),
            // Auditoría #10: el técnico sólo ve sus servicios asignados (D019).
            'isTechnician' => $user->isTechnician(),
            'delegatedAgendas' => $agenda->delegatedAgendasFor($user),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Appointment::class);

        return view('appointments.create', [
            'services' => Service::query()->with('client')->whereNotIn('status', ['finished', 'cancelled'])->latest()->get(),
        ]);
    }

    public function store(StoreAppointmentRequest $request, AgendaService $agenda): RedirectResponse
    {
        try {
            $agenda->schedule(
                $request->validated('service_id'),
                Carbon::parse($request->validated('starts_at')),
                $request->validated('ends_at') ? Carbon::parse($request->validated('ends_at')) : null,
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('appointments.index')->with('success', 'Turno programado.');
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment, AgendaService $agenda): RedirectResponse
    {
        $this->authorize('update', $appointment);

        try {
            $agenda->reschedule(
                $appointment,
                Carbon::parse($request->validated('starts_at')),
                $request->validated('ends_at') ? Carbon::parse($request->validated('ends_at')) : null,
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('appointments.index')->with('success', 'Turno reprogramado.');
    }

    public function cancel(Request $request, Appointment $appointment, AgendaService $agenda): RedirectResponse
    {
        $this->authorize('cancel', $appointment);

        try {
            $agenda->cancel($appointment, $request->input('reason'), $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('appointments.index')->with('success', 'Turno cancelado.');
    }

    public function done(Request $request, Appointment $appointment, AgendaService $agenda): RedirectResponse
    {
        $this->authorize('update', $appointment);

        try {
            $agenda->done($appointment, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('appointments.index')->with('success', 'Turno marcado como realizado.');
    }

    // ------------------------------------------------------------------
    // F9-E — Delegaciones de visibilidad de agenda (solo appointments.manage).
    // ------------------------------------------------------------------

    public function grants(Request $request, AgendaService $agenda): View
    {
        $this->authorize('manage', Appointment::class);

        return view('appointments.grants', [
            'grants' => $agenda->allGrants(),
            'grantors' => User::query()->whereHas('specialists')->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function grantStore(Request $request, AgendaService $agenda): RedirectResponse
    {
        $this->authorize('manage', Appointment::class);

        $validated = $request->validate([
            'grantor_user_id' => ['required', 'integer', 'exists:users,id'],
            'grantee_user_id' => ['required', 'integer', 'exists:users,id', 'different:grantor_user_id'],
        ]);

        try {
            $agenda->grantAgenda(
                User::findOrFail($validated['grantor_user_id']),
                User::findOrFail($validated['grantee_user_id']),
                $request->user(),
            );
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('appointments.grants')->with('success', 'Delegación otorgada.');
    }

    public function grantDestroy(Request $request, AgendaVisibilityGrant $grant): RedirectResponse
    {
        $this->authorize('manage', Appointment::class);

        app(AgendaService::class)->revokeGrant($grant, $request->user());

        return redirect()->route('appointments.grants')->with('success', 'Delegación revocada.');
    }
}
