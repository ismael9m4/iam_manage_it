@extends('layouts.app')
@section('title', 'Agenda - '.config('app.name'))
@section('header-title', $globalAgenda
    ? 'Agenda — Todos los servicios'
    : ($isTechnician ? 'Agenda — Mis servicios asignados' : 'Agenda'))
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <form method="GET" action="{{ route('appointments.index') }}" class="flex flex-wrap items-end gap-2">
        <div>
            <label class="block text-xs font-medium text-gray-600">Desde</label>
            <input type="date" name="from" value="{{ request('from') }}"
                   class="rounded border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600">Hasta</label>
            <input type="date" name="to" value="{{ request('to') }}"
                   class="rounded border border-gray-300 px-3 py-2 text-sm">
        </div>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
        <a href="{{ route('appointments.index') }}" class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Limpiar</a>
    </form>
    <div class="flex items-center gap-2">
        @can('manage', \App\Models\Appointment::class)
            <a href="{{ route('appointments.grants') }}" class="rounded border border-blue-600 px-4 py-2 text-sm text-blue-600 hover:bg-blue-50">Delegaciones</a>
        @endcan
        @can('create', \App\Models\Appointment::class)
            <a href="{{ route('appointments.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo turno</a>
        @endcan
    </div>
</div>

@error('from') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror
@error('to') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror

@if ($globalAgenda)
    <div class="mb-4 rounded bg-indigo-50 border border-indigo-200 px-4 py-2 text-sm text-indigo-800">
        Estás viendo <strong>todos los servicios</strong> de la Agenda (admin/manager).
    </div>
@elseif ($isTechnician)
    <div class="mb-4 rounded bg-gray-50 border border-gray-200 px-4 py-2 text-sm text-gray-700">
        Viendo <strong>sólo tus servicios asignados</strong> en la Agenda.
    </div>
@else
    <div class="mb-4 rounded bg-gray-50 border border-gray-200 px-4 py-2 text-sm text-gray-700">
        Viendo <strong>tu agenda</strong>@if ($delegatedAgendas->isNotEmpty())
            @foreach ($delegatedAgendas as $grant)
                · incluye la agenda de <strong>{{ $grant->grantor?->name }}</strong>
            @endforeach
        @endif.
    </div>
@endif

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Inicio</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Fin</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Servicio</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Especialista</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                @auth
                    <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Acciones</th>
                @endauth
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($appointments as $appointment)
                @php($apptIsActive = $appointment->isActive())
                <tr>
                    <td class="px-4 py-2 text-gray-900">{{ $appointment->starts_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $appointment->ends_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $appointment->service?->number }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $appointment->service?->client?->displayName() }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $appointment->service?->currentAssignment?->specialist?->displayName() ?? '—' }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $appointment->status->isTerminal() ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                            {{ $appointment->status->label() }}
                        </span>
                    </td>
                    @can('update', $appointment)
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            @if ($apptIsActive)
                                <form method="POST" action="{{ route('appointments.done', $appointment) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="text-green-600 hover:underline" title="Marcar como realizado">Realizado</button>
                                </form>
                                <form method="POST" action="{{ route('appointments.cancel', $appointment) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="ml-2 text-red-600 hover:underline" title="Cancelar turno">Cancelar</button>
                                </form>
                                <form method="POST" action="{{ route('appointments.reschedule', $appointment) }}" class="inline-block ml-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="datetime-local" name="starts_at" value="{{ $appointment->starts_at?->format('Y-m-d\TH:i') }}" class="rounded border border-gray-300 px-1 py-0.5 text-xs">
                                    <button class="text-blue-600 hover:underline">Reprogramar</button>
                                </form>
                            @endif
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No se encontraron turnos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $appointments->links() }}</div>
@endsection
