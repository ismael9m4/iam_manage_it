@extends('layouts.app')
@section('title', 'Afiliaciones - '.config('app.name'))
@section('header-title', 'Afiliaciones')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('affiliations.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cliente o plan..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">Todos los estados</option>
            @foreach (\App\Enums\AffiliationStatus::cases() as $statusCase)
                <option value="{{ $statusCase->value }}" @selected(request('status') === $statusCase->value)>{{ $statusCase->label() }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Affiliation::class)
        <a href="{{ route('affiliations.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nueva afiliación</a>
    @endcan
</div>

<div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
    <span class="font-semibold text-base text-gray-800">Catálogos:</span>
    @can('viewAny', \App\Models\Plan::class)
        <a href="{{ route('affiliations.plans.index') }}" class="rounded border border-gray-300 bg-white px-3 py-1.5 text-gray-700 hover:bg-gray-100">Planes</a>
    @endcan
    @can('viewAny', \App\Models\EquipmentType::class)
        <a href="{{ route('affiliations.equipment-types.index') }}" class="rounded border border-gray-300 bg-white px-3 py-1.5 text-gray-700 hover:bg-gray-100">Tipos de equipo</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Plan</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Documento</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Desde</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Monto mensual</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($affiliations as $affiliation)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('affiliations.show', $affiliation) }}" class="hover:text-blue-600">
                            {{ $affiliation->client?->displayName() }}
                        </a>
                    </td>
                    <td class="px-4 py-2 text-gray-600">{{ $affiliation->plan?->name }}</td>
                    <td class="px-4 py-2 text-gray-600">
                        @if ($affiliation->document_type)
                            {{ strtoupper($affiliation->document_type) }} {{ \App\Services\DocumentNormalizer::mask($affiliation->affiliation_number) }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-4 py-2 text-gray-600">{{ optional($affiliation->start_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-2 text-gray-600">$ {{ number_format($affiliation->monthly_amount, 2) }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs
                            @if($affiliation->status->value === 'active') bg-green-100 text-green-700
                            @elseif($affiliation->status->value === 'suspended') bg-yellow-100 text-yellow-700
                            @elseif($affiliation->status->value === 'finished') bg-blue-100 text-blue-700
                            @else bg-gray-100 text-gray-600 @endif">
                            {{ $affiliation->status->label() }}
                        </span>
                    </td>
                    <td class="px-4 py-2 flex gap-2">
                        <a href="{{ route('affiliations.show', $affiliation) }}" class="text-blue-600 hover:underline">Ver</a>
                        @can('update', $affiliation)
                            <a href="{{ route('affiliations.edit', $affiliation) }}" class="text-indigo-600 hover:underline">Editar</a>
                        @endcan
                        @can('delete', $affiliation)
                            @if (! $affiliation->status->isTerminal())
                                <button type="button" class="text-red-600 hover:underline"
                                        onclick="if (confirm('¿Dar de baja esta afiliación? (cancelación definitiva, no se elimina el historial)')) document.getElementById('destroy-{{ $affiliation->id }}').submit();">
                                    Dar de baja
                                </button>
                                <form id="destroy-{{ $affiliation->id }}" method="POST" action="{{ route('affiliations.destroy', $affiliation) }}" class="hidden">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No se encontraron afiliaciones.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $affiliations->links() }}</div>
@endsection
