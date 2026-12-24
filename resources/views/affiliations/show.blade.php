@extends('layouts.app')
@section('title', 'Afiliación - '.config('app.name'))
@section('header-title', 'Afiliación · '.($affiliation->client?->displayName() ?? '#'.$affiliation->id))
@section('content')
<div class="mb-4 flex gap-2 items-center">
    @can('update', $affiliation)
        <a href="{{ route('affiliations.edit', $affiliation) }}" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Editar</a>
    @endcan
    @can('changeStatus', $affiliation)
        @if (count($affiliation->status->allowedTransitions()) > 0)
            <form method="POST" action="{{ route('affiliations.status', $affiliation) }}" class="flex items-center gap-2">
                @csrf
                @method('PATCH')
                <select name="to_status" class="rounded border border-gray-300 px-3 py-2 text-sm">
                    @foreach ($affiliation->status->allowedTransitions() as $transition)
                        <option value="{{ $transition->value }}">{{ $transition->label() }}</option>
                    @endforeach
                </select>
                <input type="text" name="reason" placeholder="Motivo (opcional)" class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-56">
                <button class="rounded bg-amber-500 px-4 py-2 text-sm text-white hover:bg-amber-600">Cambiar estado</button>
            </form>
        @endif
    @endcan
    @can('delete', $affiliation)
        @if (! $affiliation->status->isTerminal())
            <form method="POST" action="{{ route('affiliations.destroy', $affiliation) }}"
                  onsubmit="return confirm('¿Dar de baja esta afiliación? (cancelación definitiva, no se elimina el historial)')">
                @csrf
                @method('DELETE')
                <button class="rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Dar de baja</button>
            </form>
        @endif
    @endcan
    <a href="{{ route('affiliations.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300 ml-auto">Volver</a>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-3">Detalle de la afiliación</h3>
    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
        <div>
            <dt class="text-gray-500">Cliente</dt>
            <dd class="font-medium">
                <a href="{{ route('clients.show', $affiliation->client) }}" class="text-blue-600 hover:underline">
                    {{ $affiliation->client?->displayName() }}
                </a>
            </dd>
        </div>
        <div>
            <dt class="text-gray-500">Documento</dt>
            <dd class="font-medium">
                @if ($affiliation->document_type)
                    {{ strtoupper($affiliation->document_type) }} {{ \App\Services\DocumentNormalizer::mask($affiliation->affiliation_number) }}
                @else
                    —{{-- D02 (F9-C): documento sincronizado con el cliente. --}}
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-gray-500">Plan</dt>
            <dd class="font-medium">
                <a href="{{ route('affiliations.plans.show', $affiliation->plan) }}" class="text-blue-600 hover:underline">
                    {{ $affiliation->plan?->name }}
                </a>
            </dd>
        </div>
        <div>
            <dt class="text-gray-500">Estado</dt>
            <dd><span class="rounded px-2 py-0.5 text-xs
                @if($affiliation->status->value === 'active') bg-green-100 text-green-700
                @elseif($affiliation->status->value === 'suspended') bg-yellow-100 text-yellow-700
                @elseif($affiliation->status->value === 'finished') bg-blue-100 text-blue-700
                @else bg-gray-100 text-gray-600 @endif">{{ $affiliation->status->label() }}</span></dd>
        </div>
        <div>
            <dt class="text-gray-500">Desde</dt>
            <dd class="font-medium">{{ optional($affiliation->start_date)->format('d/m/Y') }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Hasta</dt>
            <dd class="font-medium">{{ optional($affiliation->end_date)->format('d/m/Y') ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Monto mensual (congelado)</dt>
            <dd class="font-medium">$ {{ number_format($affiliation->monthly_amount, 2) }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Frecuencia</dt>
            <dd class="font-medium">{{ $affiliation->billing_frequency->label() }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Modo de cobro</dt>
            <dd class="font-medium">{{ $affiliation->charging_mode->label() }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Día de facturación</dt>
            <dd class="font-medium">{{ $affiliation->billing_day }}</dd>
        </div>
    </dl>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-3">Cobertura del plan (D023)</h3>
    @if ($coverageData['lines']->isEmpty())
        <p class="text-gray-500 text-sm">El plan no define límites por tipo de equipo.</p>
    @else
        {{-- Contenedor con scroll: la tabla no fuerza scroll horizontal de la página. --}}
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo de equipo</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Límite</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cubiertos</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($coverageData['lines'] as $line)
                    <tr>
                        <td class="px-3 py-2">{{ $line['equipment_type_name'] }}</td>
                        <td class="px-3 py-2">{{ $line['limit'] }}</td>
                        <td class="px-3 py-2">{{ $line['covered'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <p class="text-xs text-gray-400 mt-2">Los equipos cubribles (pertenecientes al cliente, afiliación vigente y estado no terminal) se incorporan en Fase 3 (dominio Equipment).</p>
    @endif
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-3">Historial de estados</h3>
    @if ($affiliation->statusHistory->isEmpty())
        <p class="text-gray-500 text-sm">Sin historial de estados.</p>
    @else
        {{-- Contenedor con scroll: la tabla no fuerza scroll horizontal de la página. --}}
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Fecha</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">De</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">A</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Motivo</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Usuario</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($affiliation->statusHistory as $history)
                    <tr>
                        <td class="px-3 py-2">{{ $history->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-2">{{ $history->from_status?->label() ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $history->to_status?->label() ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $history->reason ?: '—' }}</td>
                        <td class="px-3 py-2">{{ $history->user?->name ?: 'Sistema' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    @endif
</div>
@endsection
