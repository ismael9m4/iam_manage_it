@extends('layouts.app')
@section('title', 'Proveedores - '.config('app.name'))
@section('header-title', 'Proveedores')
@section('content')
<div class="mb-4 flex items-center justify-between gap-3">
    <a href="{{ route('spare_parts.index') }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Repuestos</a>
    @can('create', \App\Models\Supplier::class)
        <a href="{{ route('spare_parts.suppliers.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo proveedor</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Nombre</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Contacto</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Teléfono</th>
                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Repuestos</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($suppliers as $supplier)
                <tr>
                    <td class="px-4 py-2 text-gray-900 font-medium">{{ $supplier->name }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $supplier->contact ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $supplier->phone ?? '—' }}</td>
                    <td class="px-4 py-2 text-center text-gray-900">{{ $supplier->spare_parts_count }}</td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">
                        <a href="{{ route('spare_parts.suppliers.show', $supplier) }}" class="text-blue-600 hover:underline">Ver</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No se encontraron proveedores.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $suppliers->links() }}</div>
@endsection
