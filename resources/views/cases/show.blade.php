@extends('layouts.app')
@section('title', 'Caso '.$case->number.' - '.config('app.name'))
@section('header-title', 'Caso '.$case->number)
@section('content')
<div class="bg-white rounded-lg shadow p-6">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">{{ $case->title }}</h2>
            <p class="text-xs text-gray-500 mt-1">{{ $case->number }} · Cliente: {{ $case->client?->displayName() }}</p>
        </div>
        <span class="rounded px-3 py-1 text-xs bg-blue-100 text-blue-700">{{ $case->status }}</span>
    </div>
    <p class="mt-4 text-sm whitespace-pre-line">{{ $case->description ?: 'Sin descripción.' }}</p>
</div>
<div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="font-semibold mb-3">Línea de tiempo (append-only)</h3>
        <ol class="border-l border-gray-200 ml-2 space-y-3">
            @foreach ($case->events as $event)
                <li class="ml-4 text-sm">
                    <p class="font-medium">{{ $event->event_type }}
                        @if ($event->from_status || $event->to_status)
                            <span class="text-gray-500">{{ $event->from_status }} → {{ $event->to_status }}</span>
                        @endif
                    </p>
                    <p class="text-xs text-gray-500">{{ $event->created_at?->format('d/m/Y H:i') }} · {{ $event->user?->name ?? 'Sistema' }}</p>
                    @if ($event->body) <p class="mt-1 whitespace-pre-line">{{ $event->body }}</p> @endif
                </li>
            @endforeach
        </ol>
    </div>
    <div class="space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-3">Tickets vinculados</h3>
            <ul class="text-sm space-y-1">
                @forelse ($case->tickets as $ticket)
                    <li>
                        <a href="{{ route('tickets.show', $ticket) }}" class="text-blue-600 hover:underline">{{ $ticket->number }}</a>
                        · {{ $ticket->subject }} · {{ $ticket->status?->label() }}
                        @if ($ticket->service)
                            · Servicio {{ $ticket->service->number }}
                        @endif
                    </li>
                @empty
                    <li class="text-gray-500">Sin tickets vinculados.</li>
                @endforelse
            </ul>
            @if ($case->status !== 'closed')
                @can('update', $case)
                    <form method="POST" action="{{ route('cases.tickets.store', $case) }}" class="mt-3 flex gap-2">
                        @csrf
                        <input name="ticket_number" required placeholder="TKT-000001" class="rounded border border-gray-300 px-2 py-1 text-sm">
                        <button class="rounded bg-blue-600 px-3 py-1 text-xs text-white">Vincular ticket</button>
                    </form>
                    @error('ticket_number')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    @error('ticket')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                @endcan
            @endif
        </div>
        @if ($case->status !== 'closed')
            @can('close', $case)
                <form method="POST" action="{{ route('cases.close', $case) }}" class="bg-white rounded-lg shadow p-6 space-y-2">
                    @csrf
                    <h3 class="font-semibold">Cerrar caso</h3>
                    <textarea name="resolution_summary" rows="3" required minlength="5" placeholder="Resumen de la resolución" class="w-full rounded border border-gray-300 px-3 py-2 text-sm"></textarea>
                    @error('resolution_summary')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <button class="rounded bg-gray-800 px-3 py-1.5 text-xs text-white">Cerrar caso</button>
                </form>
            @endcan
        @else
            <div class="bg-white rounded-lg shadow p-6 text-sm">
                <h3 class="font-semibold mb-2">Resolución</h3>
                <p class="whitespace-pre-line">{{ $case->resolution_summary }}</p>
            </div>
        @endif
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-3">Equipos vinculados</h3>
            <ul class="text-sm space-y-1">
                @forelse ($case->equipment as $item)
                    <li><a href="{{ route('equipment.show', $item) }}" class="text-blue-600 hover:underline">{{ $item->internal_code }}</a></li>
                @empty
                    <li class="text-gray-500">Sin equipos vinculados.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
