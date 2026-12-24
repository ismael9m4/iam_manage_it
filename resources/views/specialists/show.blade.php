@extends('layouts.app')
@section('title', $specialist->displayName().' - '.config('app.name'))
@section('header-title', 'Técnico')
@section('content')
<div class="mb-4 flex gap-2">
    <a href="{{ route('specialists.index') }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
    @can('update', $specialist)
        <a href="{{ route('specialists.edit', $specialist) }}" class="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">Editar</a>
    @endcan
    <span class="ml-auto self-center rounded px-3 py-1 text-sm {{ $specialist->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
        {{ $specialist->status }}
    </span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white rounded-lg shadow p-6 space-y-3">
            <h3 class="text-lg font-semibold text-gray-800">{{ $specialist->displayName() }}</h3>
            <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                <div><span class="text-gray-500">Tipo profesional:</span> {{ $specialist->professional_type?->label() ?? '—' }}</div>
                <div><span class="text-gray-500">Especialidad:</span> {{ $specialist->specialty ?? '—' }}</div>
                <div><span class="text-gray-500">DNI:</span> {{ $specialist->dni ?? '—' }}</div>
                <div><span class="text-gray-500">Email:</span> {{ $specialist->email ?? '—' }}</div>
                <div><span class="text-gray-500">Teléfono:</span> {{ $specialist->phone ?? '—' }}</div>
                <div><span class="text-gray-500">Móvil:</span> {{ $specialist->mobile ?? '—' }}</div>
                <div><span class="text-gray-500">Movilidad:</span> {{ $specialist->has_mobility ? 'Sí' : 'No' }}</div>
                <div><span class="text-gray-500">Dirección:</span> {{ $specialist->address ?? '—' }}</div>
                <div><span class="text-gray-500">Usuario:</span> {{ $specialist->user?->name ?? '—' }}</div>
            </div>
            @if ($specialist->notes)
                <p class="text-sm text-gray-700"><span class="font-medium">Notas:</span> {{ $specialist->notes }}</p>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Asignaciones</h3>
            @forelse ($specialist->assignments as $assignment)
                <div class="text-sm py-1">
                    {{ $assignment->service?->number }} —
                    {{ $assignment->assigned_at?->format('d/m/Y H:i') }}
                    @if ($assignment->unassigned_at)
                        &rarr; sin asignar ({{ $assignment->unassigned_at->format('d/m/Y H:i') }})
                    @else
                        <span class="text-green-700">(vigente)</span>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">Sin asignaciones registradas.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection