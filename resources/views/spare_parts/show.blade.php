@extends('layouts.app')
@section('title', $part->code.' - Repuestos - '.config('app.name'))
@section('header-title', 'Repuesto '.$part->code)
@section('content')
<div class="mb-4 flex flex-wrap items-center gap-2">
    <a href="{{ route('spare_parts.index') }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
    @can('update', $part)
        <a href="{{ route('spare_parts.edit', $part) }}" class="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">Editar</a>
    @endcan
    @can('delete', $part)
        <button type="button" class="rounded bg-red-600 px-3 py-1.5 text-sm text-white hover:bg-red-700"
                onclick="if (confirm('¿Eliminar este repuesto?')) document.getElementById('delete-part-form').submit();">
            Eliminar
        </button>
        <form id="delete-part-form" method="POST" action="{{ route('spare_parts.destroy', $part) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endcan
    <span class="ml-auto self-center rounded px-3 py-1 text-sm {{ $part->active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
        {{ $part->active ? 'Activo' : 'Inactivo' }}
    </span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-lg shadow p-6 space-y-3">
        <h3 class="text-lg font-semibold text-gray-800">Detalle</h3>
        <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
            <div><span class="text-gray-500">Código:</span> {{ $part->code }}</div>
            <div><span class="text-gray-500">Nombre:</span> {{ $part->name }}</div>
            <div><span class="text-gray-500">Categoría:</span> {{ $part->category ?? '—' }}</div>
            <div><span class="text-gray-500">Marca compatible:</span> {{ $part->compatible_brand ?? '—' }}</div>
            <div><span class="text-gray-500">Costo:</span> {{ number_format((float) $part->cost, 2, ',', '.') }}</div>
            <div><span class="text-gray-500">Precio:</span> {{ number_format((float) $part->price, 2, ',', '.') }}</div>
            <div>
                <span class="text-gray-500">Stock:</span>
                <span class="{{ $part->stock !== null && $part->min_stock !== null && $part->stock < $part->min_stock ? 'text-red-600 font-medium' : '' }}">
                    {{ $part->stock ?? '—' }}
                </span>
            </div>
            <div><span class="text-gray-500">Stock mínimo:</span> {{ $part->min_stock ?? '—' }}</div>
            <div><span class="text-gray-500">Proveedor:</span> {{ $part->supplier?->name ?? '—' }}</div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-3">Presupuestos que lo referencian (snapshot #29)</h3>
        @php($uses = $part->budgetItems()->with('budget')->limit(10)->get())
        @forelse ($uses as $item)
            <div class="text-sm text-gray-700 py-1">
                <a href="{{ route('budgets.show', $item->budget) }}" class="text-blue-600 hover:underline">{{ $item->budget->number }}</a>
                <span class="text-gray-400">· {{ $item->description }} × {{ $item->quantity }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Aún no está referenciado por ningún presupuesto.</p>
        @endforelse
    </div>
</div>
@endsection