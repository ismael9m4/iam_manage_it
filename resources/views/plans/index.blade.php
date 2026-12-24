@extends('layouts.app')
@section('title', 'Planes - '.config('app.name'))
@section('header-title', 'Planes de afiliación')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('affiliations.plans.index') }}" class="flex items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar por nombre..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    <div class="flex gap-2">
        <a href="{{ route('affiliations.equipment-types.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Tipos de equipo</a>
        @can('create', \App\Models\Plan::class)
            <a href="{{ route('affiliations.plans.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo plan</a>
        @endcan
    </div>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Plan</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Precio mensual</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cobertura</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($plans as $plan)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('affiliations.plans.show', $plan) }}" class="hover:text-blue-600">{{ $plan->name }}</a>
                    </td>
                    <td class="px-4 py-2 text-gray-600">$ {{ number_format($plan->monthly_price, 2) }}</td>
                    <td class="px-4 py-2 text-gray-600">
                        {{ $plan->items->count() }} tipo(s)
                    </td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs
                            @if($plan->active) bg-green-100 text-green-700 @else bg-gray-100 text-gray-600 @endif">
                            {{ $plan->active ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="px-4 py-2 flex gap-2">
                        <a href="{{ route('affiliations.plans.show', $plan) }}" class="text-blue-600 hover:underline">Ver</a>
                        @can('update', $plan)
                            <a href="{{ route('affiliations.plans.edit', $plan) }}" class="text-indigo-600 hover:underline">Editar</a>
                        @endcan
                        @can('delete', $plan)
                            <button type="button" class="text-red-600 hover:underline"
                                    onclick="if (confirm('¿Eliminar el plan {{ $plan->name }}?')) document.getElementById('delete-plan-{{ $plan->id }}').submit();">
                                Eliminar
                            </button>
                            <form id="delete-plan-{{ $plan->id }}" method="POST" action="{{ route('affiliations.plans.destroy', $plan) }}" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No se encontraron planes.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $plans->links() }}</div>
@endsection
