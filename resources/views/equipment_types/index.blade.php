@extends('layouts.app')
@section('title', 'Tipos de equipo - '.config('app.name'))
@section('header-title', 'Tipos de equipo')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('affiliations.equipment-types.index') }}" class="flex items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar por nombre..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\EquipmentType::class)
        <a href="{{ route('affiliations.equipment-types.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo tipo</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo de equipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($equipmentTypes as $equipmentType)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">{{ $equipmentType->name }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs
                            @if($equipmentType->active) bg-green-100 text-green-700 @else bg-gray-100 text-gray-600 @endif">
                            {{ $equipmentType->active ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="px-4 py-2 flex gap-2">
                        @can('update', $equipmentType)
                            <a href="{{ route('affiliations.equipment-types.edit', $equipmentType) }}" class="text-indigo-600 hover:underline">Editar</a>
                        @endcan
                        @can('delete', $equipmentType)
                            <form method="POST" action="{{ route('affiliations.equipment-types.destroy', $equipmentType) }}"
                                  onsubmit="return confirm('¿Eliminar este tipo de equipo?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-600 hover:underline">Eliminar</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 py-8 text-center text-gray-500">No se encontraron tipos de equipo.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $equipmentTypes->links() }}</div>
@endsection
