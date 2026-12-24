@extends('layouts.app')
@section('title', 'Sede '.$site->code.' - '.config('app.name'))
@section('header-title', 'Sede '.$site->code)
@section('content')
<div class="bg-white rounded-lg shadow p-6">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">{{ $site->name }}</h2>
            <p class="text-xs text-gray-500 mt-1">{{ $site->code }} · {{ $site->active ? 'Activa' : 'Inactiva' }}</p>
        </div>
        @can('update', $site)
            <a href="{{ route('sites.edit', $site) }}" class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Editar</a>
        @endcan
    </div>
    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div><dt class="text-gray-500">Cliente</dt><dd>{{ $site->client?->displayName() ?? '—' }}</dd></div>
        <div><dt class="text-gray-500">Dirección</dt><dd>{{ $site->address ?? '—' }}</dd></div>
    </dl>
</div>
<div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="font-semibold mb-3">Activos (máx. 50)</h3>
        <ul class="text-sm space-y-1">
            @forelse ($equipment as $item)
                <li>
                    <a href="{{ route('equipment.show', $item) }}" class="text-blue-600 hover:underline">{{ $item->internal_code }}</a>
                    <span class="text-gray-500">{{ $item->equipmentType?->name }}</span>
                </li>
            @empty
                <li class="text-gray-500">Sin activos registrados.</li>
            @endforelse
        </ul>
    </div>
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="font-semibold mb-3">Tickets (máx. 50)</h3>
        <ul class="text-sm space-y-1">
            @forelse ($tickets as $ticket)
                <li>
                    <a href="{{ route('tickets.show', $ticket) }}" class="text-blue-600 hover:underline">{{ $ticket->number }}</a>
                    <span class="text-gray-500">{{ $ticket->subject }}</span>
                </li>
            @empty
                <li class="text-gray-500">Sin tickets registrados.</li>
            @endforelse
        </ul>
    </div>
</div>
@can('delete', $site)
    <form method="POST" action="{{ route('sites.destroy', $site) }}" class="mt-6"
          onsubmit="return confirm('¿Desactivar la sede? Los datos se conservan.');">
        @csrf
        @method('DELETE')
        <button class="rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Desactivar sede</button>
    </form>
@endcan
@endsection
