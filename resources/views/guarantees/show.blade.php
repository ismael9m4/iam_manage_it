@extends('layouts.app')
@section('title', 'Garantía '.$guarantee->ulid.' - '.config('app.name'))
@section('header-title', 'Garantía '.$guarantee->ulid)
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-lg shadow p-6">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Garantía de servicio</h2>
                <p class="text-sm text-gray-500">Servicio {{ $guarantee->service?->number ?? '—' }}</p>
            </div>
            <span class="rounded px-3 py-1 text-xs font-medium {{ $guarantee->status === 'annulled' ? 'bg-gray-100 text-gray-600' : ($guarantee->isExpired() ? 'bg-red-100 text-red-700' : ($guarantee->isExpiring() ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700')) }}">
                {{ $guarantee->stateLabel() }}
            </span>
        </div>

        <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="text-gray-500">Equipo</dt><dd class="font-medium text-gray-900">{{ $guarantee->equipment?->internal_code ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Cliente</dt><dd>{{ $guarantee->client?->displayName() ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Inicio</dt><dd>{{ $guarantee->start_date->format('d/m/Y') }}</dd></div>
            <div><dt class="text-gray-500">Fin</dt><dd>{{ $guarantee->end_date->format('d/m/Y') }}</dd></div>
            <div><dt class="text-gray-500">Período</dt><dd>{{ $guarantee->period_value }} {{ $guarantee->period_unit }}</dd></div>
            <div><dt class="text-gray-500">Sticker de garantía</dt><dd>{{ $guarantee->sticker_generated_at?->format('d/m/Y H:i') ?? 'No generado' }}</dd></div>
            @if ($guarantee->status === 'annulled')
                <div class="sm:col-span-2">
                    <dt class="text-gray-500">Anulación</dt>
                    <dd>{{ $guarantee->annulled_reason }} <span class="text-gray-400">— {{ $guarantee->annulledBy?->name ?? '—' }}</span></dd>
                </div>
            @endif
        </dl>

        @if ($guarantee->status === 'active')
            <div class="mt-6 flex flex-wrap gap-2">
                @can('annul', $guarantee)
                    <form method="POST" action="{{ route('guarantees.annul', $guarantee) }}" class="flex flex-wrap items-center gap-2"
                          onsubmit="return confirm('¿Anular la garantía? Esta acción queda registrada.')">
                        @csrf
                        <input type="text" name="reason" placeholder="Motivo de anulación *" required
                               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
                        <button class="rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Anular</button>
                    </form>
                @endcan
            </div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Sticker de garantía</h3>
            @if ($guarantee->service?->equipment()->exists())
                @if ($guarantee->sticker_generated_at)
                    <p class="text-sm text-green-700 mb-3">Sticker generado el {{ $guarantee->sticker_generated_at->format('d/m/Y H:i') }}.</p>
                @else
                    <p class="text-sm text-gray-500 mb-3">Aún no se generó el sticker. Puede generarse desde "QR y Etiquetas".</p>
                @endif
            @else
                <p class="text-sm text-gray-500">El servicio no tiene equipos asociados.</p>
            @endif
            <a href="{{ route('qr_labels.create') }}" class="inline-block rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Generar etiqueta</a>
        </div>

        @if ($guarantee->service)
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-900 mb-3">Servicio</h3>
                <p class="text-sm text-gray-700">N° {{ $guarantee->service->number }}</p>
                <p class="text-sm text-gray-500">{{ $guarantee->service->work_performed ?? $guarantee->service->problem_description ?? '' }}</p>
            </div>
        @endif
    </div>
</div>
@endsection