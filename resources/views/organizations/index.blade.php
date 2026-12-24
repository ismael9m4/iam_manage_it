@extends('layouts.app')
@section('title', 'Organizaciones - '.config('app.name'))
@section('header-title', 'Organizaciones (multiempresa)')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('organizations.index') }}" class="flex items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar por nombre..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Organization::class)
        <a href="{{ route('organizations.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nueva organización</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Organización</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Nombre comercial</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">CUIT</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Usuarios</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($organizations as $organization)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('organizations.show', $organization) }}" class="hover:text-blue-600">{{ $organization->name }}</a>
                    </td>
                    <td class="px-4 py-2 text-gray-600">{{ $organization->trade_name ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-600">{{ $organization->tax_id ? \App\Services\DocumentNormalizer::mask($organization->tax_id) : '—' }}</td>
                    <td class="px-4 py-2 text-gray-600">{{ $organization->users_count }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs
                            @if($organization->active) bg-green-100 text-green-700 @else bg-gray-100 text-gray-600 @endif">
                            {{ $organization->active ? 'Activa' : 'Inactiva' }}
                        </span>
                    </td>
                    <td class="px-4 py-2 flex gap-2">
                        <a href="{{ route('organizations.show', $organization) }}" class="text-blue-600 hover:underline">Ver</a>
                        @can('update', $organization)
                            <a href="{{ route('organizations.edit', $organization) }}" class="text-indigo-600 hover:underline">Editar</a>
                        @endcan
                        @can('delete', $organization)
                            <button type="button" class="text-red-600 hover:underline"
                                    onclick="if (confirm('¿Eliminar la organización {{ $organization->name }}?')) document.getElementById('delete-org-{{ $organization->id }}').submit();">
                                Eliminar
                            </button>
                            <form id="delete-org-{{ $organization->id }}" method="POST" action="{{ route('organizations.destroy', $organization) }}" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron organizaciones.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $organizations->links() }}</div>
@endsection
