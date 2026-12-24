@extends('layouts.app')
@section('title', $supplier->name.' - Proveedores - '.config('app.name'))
@section('header-title', $supplier->name)
@section('content')
<div class="mb-4 flex flex-wrap items-center gap-2">
    <a href="{{ route('spare_parts.suppliers.index') }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
    @can('update', $supplier)
        <a href="{{ route('spare_parts.suppliers.edit', $supplier) }}" class="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">Editar</a>
    @endcan
    @can('delete', $supplier)
        <button type="button" class="rounded bg-red-600 px-3 py-1.5 text-sm text-white hover:bg-red-700"
                onclick="if (confirm('¿Eliminar este proveedor?')) document.getElementById('delete-supplier-form').submit();">
            Eliminar
        </button>
        <form id="delete-supplier-form" method="POST" action="{{ route('spare_parts.suppliers.destroy', $supplier) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endcan
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-lg shadow p-6 space-y-3">
        <h3 class="text-lg font-semibold text-gray-800">Detalle</h3>
        <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
            <div><span class="text-gray-500">CUIT / Tax ID:</span> {{ $supplier->tax_id ?? '—' }}</div>
            <div><span class="text-gray-500">Contacto:</span> {{ $supplier->contact ?? '—' }}</div>
            <div><span class="text-gray-500">Teléfono:</span> {{ $supplier->phone ?? '—' }}</div>
            <div><span class="text-gray-500">Email:</span> {{ $supplier->email ?? '—' }}</div>
        </div>
        @if ($supplier->notes)
            <p class="text-sm text-gray-700"><span class="font-medium">Notas:</span> {{ $supplier->notes }}</p>
        @endif
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-3">Repuestos del catálogo</h3>
        @forelse ($supplier->spareParts as $part)
            <div class="text-sm text-gray-700 py-1">
                <a href="{{ route('spare_parts.show', $part) }}" class="text-blue-600 hover:underline">{{ $part->code }}</a>
                <span class="text-gray-400">· {{ $part->name }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Sin repuestos asociados.</p>
        @endforelse
    </div>
</div>
@endsection