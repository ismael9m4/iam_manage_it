@extends('layouts.app')
@section('title', 'Repuestos - '.config('app.name'))
@section('header-title', 'Repuestos')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('spare_parts.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Código, nombre, categoría..."
               class="rounded border border-gray-300 px-3 py-2 text-sm">
        <select name="category" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Categoría —</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(request('category') == $category)>{{ $category }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    <div class="flex gap-2">
        <a href="{{ route('spare_parts.suppliers.index') }}" class="inline-block rounded bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">Proveedores</a>
        @can('create', \App\Models\SparePart::class)
            <a href="{{ route('spare_parts.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo repuesto</a>
        @endcan
    </div>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Código</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Nombre</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Categoría</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Stock</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Precio</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($parts as $part)
                <tr>
                    <td class="px-4 py-2 text-gray-900 font-medium">{{ $part->code }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $part->name }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $part->category ?? '—' }}</td>
                    <td class="px-4 py-2 text-right text-gray-900 {{ $part->stock !== null && $part->min_stock !== null && $part->stock < $part->min_stock ? 'text-red-600 font-medium' : '' }}">
                        {{ $part->stock ?? '—' }}
                        @if ($part->stock !== null && $part->min_stock !== null && $part->stock < $part->min_stock)
                            <span class="ml-1 text-xs">(mín. {{ $part->min_stock }})</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right text-gray-900">{{ number_format((float) $part->price, 2, ',', '.') }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $part->active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                            {{ $part->active ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">
                        <a href="{{ route('spare_parts.show', $part) }}" class="text-blue-600 hover:underline">Ver</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No se encontraron repuestos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $parts->links() }}</div>
@endsection
