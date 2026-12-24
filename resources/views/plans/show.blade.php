@extends('layouts.app')
@section('title', 'Plan - '.config('app.name'))
@section('header-title', $plan->name)
@section('content')
<div class="mb-4 flex gap-2">
    @can('update', $plan)
        <a href="{{ route('affiliations.plans.edit', $plan) }}" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Editar</a>
    @endcan
    @can('delete', $plan)
        <form method="POST" action="{{ route('affiliations.plans.destroy', $plan) }}" onsubmit="return confirm('¿Eliminar este plan?')">
            @csrf
            @method('DELETE')
            <button class="rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Eliminar</button>
        </form>
    @endcan
    <a href="{{ route('affiliations.plans.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Volver</a>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-3">Detalle del plan</h3>
    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
            <dt class="text-gray-500">Precio mensual</dt>
            <dd class="font-medium">$ {{ number_format($plan->monthly_price, 2) }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Estado</dt>
            <dd><span class="rounded px-2 py-0.5 text-xs @if($plan->active) bg-green-100 text-green-700 @else bg-gray-100 text-gray-600 @endif">{{ $plan->active ? 'Activo' : 'Inactivo' }}</span></dd>
        </div>
        @if ($plan->description)
            <div class="sm:col-span-2">
                <dt class="text-gray-500">Descripción</dt>
                <dd>{{ $plan->description }}</dd>
            </div>
        @endif
    </dl>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-3">Límites por tipo de equipo</h3>
    @if ($plan->items->isEmpty())
        <p class="text-gray-500 text-sm">Este plan no define límites por tipo de equipo.</p>
    @else
        {{-- Contenedor con scroll: la tabla no fuerza scroll horizontal de la página. --}}
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo de equipo</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cantidad cubierta</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($plan->items as $item)
                    <tr>
                        <td class="px-3 py-2">{{ $item->equipmentType?->name }}</td>
                        <td class="px-3 py-2">{{ $item->quantity }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    @endif
</div>

<div class="bg-white rounded-lg shadow p-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-3">Afiliaciones</h3>
    @if ($plan->affiliations->isEmpty())
        <p class="text-gray-500 text-sm">Este plan no tiene afiliaciones.</p>
    @else
        <ul class="divide-y divide-gray-100 text-sm">
            @foreach ($plan->affiliations as $affiliation)
                <li class="py-2 flex justify-between">
                    <span>
                        <a href="{{ route('affiliations.show', $affiliation) }}" class="text-blue-600 hover:underline">
                            {{ $affiliation->client?->displayName() }}
                        </a>
                    </span>
                    <span class="text-gray-500">{{ $affiliation->status->label() }} · desde {{ optional($affiliation->start_date)->format('d/m/Y') }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
