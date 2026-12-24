@extends('layouts.app')
@section('title', $service->number.' - '.config('app.name'))
@section('header-title', 'Servicio '.$service->number)
@section('content')
<div class="mb-4 flex gap-2">
    <a href="{{ route('services.index') }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
    @can('update', $service)
        <a href="{{ route('services.edit', $service) }}" class="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">Editar</a>
    @endcan
    <span class="ml-auto self-center rounded px-3 py-1 text-sm {{ $service->status->isTerminal() ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
        {{ $service->status->label() }}
    </span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white rounded-lg shadow p-6 space-y-3">
            <h3 class="text-lg font-semibold text-gray-800">Detalle</h3>
            <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                <div><span class="text-gray-500">Cliente:</span> {{ $service->client?->displayName() }}</div>
                <div><span class="text-gray-500">Tipo:</span> {{ $service->service_type?->label() }}</div>
                <div><span class="text-gray-500">Prioridad:</span> {{ $service->priority?->label() }}</div>
                <div><span class="text-gray-500">Solicitado:</span> {{ $service->requested_at?->format('d/m/Y H:i') }}</div>
                <div><span class="text-gray-500">Programado:</span> {{ $service->scheduled_date ? $service->scheduled_date->format('d/m/Y') : '—' }}@if ($service->scheduled_time) {{ $service->scheduled_time->format('H:i') }}@endif</div>
                <div><span class="text-gray-500">Domicilio:</span> {{ $service->visit_address ?? '—' }}</div>
            </div>
            @if ($service->problem_description)
                <p class="text-sm text-gray-700"><span class="font-medium">Problema:</span> {{ $service->problem_description }}</p>
            @endif
            @if ($service->diagnosis)
                <p class="text-sm text-gray-700"><span class="font-medium">Diagnóstico:</span> {{ $service->diagnosis }}</p>
            @endif
            @if ($service->work_performed)
                <p class="text-sm text-gray-700"><span class="font-medium">Trabajo realizado:</span> {{ $service->work_performed }}</p>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Equipos</h3>
            @forelse ($service->equipment as $item)
                <div class="text-sm py-1">{{ $item->internal_code }} — {{ $item->brand }} {{ $item->model }}</div>
            @empty
                <p class="text-sm text-gray-500">Sin equipos asociados.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Historial</h3>
            <ul class="space-y-2 text-sm">
                @forelse ($service->events as $event)
                    <li class="flex items-center gap-2">
                        <span class="rounded bg-gray-100 px-2 py-0.5 text-xs">{{ $event->event_type }}</span>
                        @if ($event->from_value || $event->to_value)
                            <span>{{ $event->from_value ?? '—' }} &rarr; {{ $event->to_value ?? '—' }}</span>
                        @endif
                        <span class="text-gray-500">{{ $event->created_at?->format('d/m/Y H:i') }}</span>
                    </li>
                @empty
                    <li class="text-gray-500">Sin eventos registrados.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="space-y-5">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Especialista</h3>
            <p class="text-sm text-gray-700">{{ $service->currentAssignment?->specialist?->displayName() ?? 'Sin asignar' }}</p>
            @can('assign', $service)
                @if (! $service->currentAssignment)
                    <form method="POST" action="{{ route('services.assign', $service) }}" class="mt-3 space-y-2">
                        @csrf
                        <select name="specialist_id" required class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                            <option value="">Seleccione...</option>
                            @foreach ($specialists as $s)
                                <option value="{{ $s->id }}">{{ $s->displayName() }}</option>
                            @endforeach
                        </select>
                        <button class="w-full rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">Asignar</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('services.reassign', $service) }}" class="mt-3 space-y-2">
                        @csrf
                        <select name="specialist_id" required class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                            <option value="">Reasignar a...</option>
                            @foreach ($specialists as $s)
                                <option value="{{ $s->id }}">{{ $s->displayName() }}</option>
                            @endforeach
                        </select>
                        <button class="w-full rounded bg-amber-500 px-3 py-1.5 text-sm text-white hover:bg-amber-600">Reasignar</button>
                    </form>
                @endif
            @endcan
        </div>

        @can('update', $service)
            @if ($service->status->value === \App\Enums\ServiceStatus::Pending->value)
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Programar</h3>
                    <form method="POST" action="{{ route('services.schedule', $service) }}" class="space-y-2">
                        @csrf
                        @method('PATCH')
                        <input type="date" name="scheduled_date" value="{{ $service->scheduled_date?->format('Y-m-d') }}" required class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                        <input type="time" name="scheduled_time" value="{{ $service->scheduled_time?->format('H:i') }}" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                        <button class="w-full rounded bg-green-600 px-3 py-1.5 text-sm text-white hover:bg-green-700">Programar</button>
                    </form>
                </div>
            @endif

            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Cambiar estado</h3>
                <form method="POST" action="{{ route('services.status', ['service' => $service]) }}" class="space-y-2">
                    @csrf
                    @method('PATCH')
                    <select name="status" required class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                        @foreach ($service->status->allowedTransitions() as $target)
                            <option value="{{ $target->value }}">{{ $target->label() }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="summary_for_history" placeholder="Resumen (requerido al cerrar)" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                    <input type="text" name="observations" placeholder="Motivo / observaciones" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                    <button class="w-full rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">Aplicar</button>
                </form>
            </div>
        @endcan
    </div>
</div>
@endsection
