@extends('layouts.app')
@section('title', 'Clientes - '.config('app.name'))
@section('header-title', 'Clientes')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('clients.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar por nombre, DNI/CUIT, email..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <select name="type" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">Todos los tipos</option>
            <option value="person" @selected(request('type') === 'person')>Persona</option>
            <option value="company" @selected(request('type') === 'company')>Empresa</option>
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Client::class)
        <a href="{{ route('clients.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">
            + Nuevo cliente
        </a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Documento</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Contacto</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($clients as $client)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('clients.show', $client) }}" class="hover:text-blue-600">{{ $client->displayName() }}</a>
                    </td>
                    <td class="px-4 py-2">
                        @if ($client->isCompany())
                            <span class="rounded bg-purple-100 px-2 py-0.5 text-xs text-purple-700">Empresa</span>
                        @else
                            <span class="rounded bg-blue-100 px-2 py-0.5 text-xs text-blue-700">Persona</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-gray-600">{{ \App\Services\DocumentNormalizer::mask($client->dni ?: $client->cuit) ?: '—' }}</td>
                    <td class="px-4 py-2 text-gray-600">{{ $client->email ?: '—' }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs
                            @if($client->status->value === 'active') bg-green-100 text-green-700
                            @elseif($client->status->value === 'suspended') bg-yellow-100 text-yellow-700
                            @else bg-gray-100 text-gray-600 @endif">
                            {{ $client->status->label() }}
                        </span>
                    </td>
                    <td class="px-4 py-2 flex gap-2">
                        <a href="{{ route('clients.show', $client) }}" class="text-blue-600 hover:underline">Ver</a>
                        @can('update', $client)
                            <a href="{{ route('clients.edit', $client) }}" class="text-indigo-600 hover:underline">Editar</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron clientes.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $clients->links() }}</div>
@endsection
