@extends('layouts.app')
@section('title', 'Servicios - '.config('app.name'))
@section('header-title', 'Servicios')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('services.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Número (OS-...)"
               class="w-full rounded border border-gray-300 px-3 py-2 text-sm sm:w-48">
        <select name="client_id" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Cliente —</option>
            @foreach ($clients as $client)
                <option value="{{ $client->id }}" @selected(request('client_id') == $client->id)>{{ $client->displayName() }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Estado —</option>
            @foreach ($statuses as $value)
                <option value="{{ $value }}" @selected(request('status') == $value)>{{ \App\Enums\ServiceStatus::from($value)->label() }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Service::class)
        <a href="{{ route('services.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo servicio</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Número</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Especialista</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Prioridad</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($services as $service)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('services.show', $service) }}" class="hover:text-blue-600">{{ $service->number }}</a>
                    </td>
                    <td class="px-4 py-2 text-gray-700">{{ $service->client?->displayName() }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $service->service_type?->label() }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $service->currentAssignment?->specialist?->displayName() ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $service->priority?->label() }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $service->status->isTerminal() ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                            {{ $service->status->label() }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron servicios.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $services->links() }}</div>
@endsection
