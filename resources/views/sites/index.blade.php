@extends('layouts.app')
@section('title', 'Sedes - '.config('app.name'))
@section('header-title', 'Sedes')
@section('content')
<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <form method="GET" action="{{ route('sites.index') }}" class="flex items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Nombre o código" class="w-full rounded border border-gray-300 px-3 py-2 text-sm sm:w-56">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Site::class)
        <a href="{{ route('sites.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nueva sede</a>
    @endcan
</div>
<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Código</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Nombre</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Dirección</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Estado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($sites as $site)
                <tr>
                    <td class="px-4 py-2 font-medium">
                        <a href="{{ route('sites.show', $site) }}" class="text-blue-600 hover:underline">{{ $site->code }}</a>
                    </td>
                    <td class="px-4 py-2">{{ $site->name }}</td>
                    <td class="px-4 py-2">{{ $site->client?->displayName() ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $site->address ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $site->active ? 'Activa' : 'Inactiva' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No se encontraron sedes.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $sites->links() }}</div>
@endsection
