@extends('layouts.app')
@section('title', 'Equipos - '.config('app.name'))
@section('header-title', 'Equipos')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('equipment.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Código, serial, marca, modelo..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <select name="equipment_type_id" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Tipo —</option>
            @foreach ($equipmentTypes as $type)
                <option value="{{ $type->id }}" @selected(request('equipment_type_id') == $type->id)>{{ $type->name }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Estado —</option>
            @foreach (\App\Enums\EquipmentStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') == $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Equipment::class)
        <a href="{{ route('equipment.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo equipo</a>
    @endcan
    <a href="{{ route('equipment.tree') }}" class="inline-block rounded border border-blue-600 px-4 py-2 text-sm text-blue-600 hover:bg-blue-50">Ver Red</a>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Código</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Marca / Modelo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Propietario</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Ubicación</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($equipment as $item)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('equipment.show', $item) }}" class="hover:text-blue-600">{{ $item->internal_code }}</a>
                    </td>
                    <td class="px-4 py-2 text-gray-700">{{ $item->equipmentType?->name }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ trim(($item->brand ?? '').' '.($item->model ?? '')) ?: '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $item->ownerClient?->displayName() ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $item->location_description ?? '—' }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $item->isTerminal() ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                            {{ $item->status?->label() }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron equipos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $equipment->links() }}</div>
@endsection
