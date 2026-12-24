@extends('layouts.app')
@section('title', 'Solicitudes - '.config('app.name'))
@section('header-title', 'Solicitudes')
@section('content')
<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <form method="GET" action="{{ route('requests.index') }}" class="flex items-center gap-2">
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Estado —</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\ServiceRequest::class)
        <a href="{{ route('requests.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nueva solicitud</a>
    @endcan
</div>
<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Número</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Tipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Ticket</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Solicitante</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Estado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($requests as $request)
                <tr>
                    <td class="px-4 py-2 font-medium">
                        <a href="{{ route('requests.show', $request) }}" class="text-blue-600 hover:underline">{{ $request->number }}</a>
                    </td>
                    <td class="px-4 py-2">{{ $request->type?->label() }}</td>
                    <td class="px-4 py-2">{{ $request->client?->displayName() ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $request->ticket?->number ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $request->requester?->name ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $request->status?->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron solicitudes.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $requests->links() }}</div>
@endsection
