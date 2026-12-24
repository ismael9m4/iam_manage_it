@extends('layouts.app')
@section('title', 'Mesa de ayuda - '.config('app.name'))
@section('header-title', 'Mesa de ayuda')
@section('content')
<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <form method="GET" action="{{ route('tickets.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Número o asunto"
               class="w-full rounded border border-gray-300 px-3 py-2 text-sm sm:w-56">
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Estado —</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Ticket::class)
        <a href="{{ route('tickets.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo ticket</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Número</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Asunto</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Responsable</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Prioridad</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Estado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($tickets as $ticket)
                <tr>
                    <td class="px-4 py-2 font-medium">
                        <a href="{{ route('tickets.show', $ticket) }}" class="text-blue-600 hover:underline">{{ $ticket->number }}</a>
                    </td>
                    <td class="px-4 py-2">{{ $ticket->subject }}</td>
                    <td class="px-4 py-2">{{ $ticket->client?->displayName() ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $ticket->currentAssignment?->user?->name ?? 'Sin asignar' }}</td>
                    <td class="px-4 py-2">{{ $ticket->priority?->label() }}</td>
                    <td class="px-4 py-2">{{ $ticket->status?->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron tickets.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
