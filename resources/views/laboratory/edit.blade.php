@extends('layouts.app')
@section('title', 'Editar '.$entry->number.' - Laboratorio - '.config('app.name'))
@section('header-title', 'Editar ingreso '.$entry->number)
@section('content')
<div class="mb-4">
    <a href="{{ route('laboratory.show', $entry) }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
</div>

<form method="POST" action="{{ route('laboratory.update', ['entry' => $entry]) }}" class="space-y-5"
      x-data="{ rows: [], nextIndex: {{ $entry->entryEquipment->count() }} }">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-lg shadow p-6 space-y-4">
        <h3 class="text-lg font-semibold text-gray-800">Datos del ingreso</h3>

        <div>
            <label class="block text-sm font-medium text-gray-700">Cliente *</label>
            <select name="client_id" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected($entry->client_id == $client->id)>{{ $client->displayName() }}</option>
                @endforeach
            </select>
            @error('client_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Fecha/hora de ingreso</label>
            <input type="datetime-local" name="entry_datetime" value="{{ $entry->entry_datetime?->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            @error('entry_datetime')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Problema informado</label>
            <textarea name="problem_report" rows="2" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('problem_report', $entry->problem_report) }}</textarea>
            @error('problem_report')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Notas de ingreso</label>
            <textarea name="intake_notes" rows="2" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('intake_notes', $entry->intake_notes) }}</textarea>
            @error('intake_notes')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-3">Equipos y accesorios</h3>

        @foreach ($entry->entryEquipment as $idx => $row)
            <div class="border border-gray-200 rounded p-4 mb-3">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 uppercase">Equipo</label>
                        <select name="equipment[{{ $idx }}][equipment_id]" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                            @foreach ($equipment as $item)
                                <option value="{{ $item->id }}" @selected($row->equipment_id == $item->id)>{{ $item->internal_code }} — {{ $item->brand }} {{ $item->model }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 uppercase">Condición de ingreso *</label>
                        <input type="text" name="equipment[{{ $idx }}][condition_in]" value="{{ $row->condition_in }}" required class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 uppercase">Observaciones</label>
                        <input type="text" name="equipment[{{ $idx }}][observations]" value="{{ $row->observations }}" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                    </div>
                </div>

                @php($rowItems = $entry->items->where('laboratory_entry_equipment_id', $row->id)->values())
                <div class="mt-3">
                    <label class="block text-xs font-medium text-gray-500 uppercase">Accesorios</label>
                    @foreach ($rowItems as $j => $item)
                        <div class="grid grid-cols-1 gap-2 mt-2 items-center sm:grid-cols-2">
                            <input type="text" name="equipment[{{ $idx }}][items][{{ $j }}][name]" value="{{ $item->name }}" placeholder="Nombre del accesorio"
                                   class="rounded border border-gray-300 px-2 py-1.5 text-sm">
                            <input type="number" min="1" name="equipment[{{ $idx }}][items][{{ $j }}][quantity]" value="{{ $item->quantity }}"
                                   class="rounded border border-gray-300 px-2 py-1.5 text-sm">
                        </div>
                    @endforeach
                    <p class="text-xs text-gray-400 mt-1">Los accesorios de este equipo se editan aquí.</p>
                </div>
            </div>
        @endforeach

        <div class="flex items-center gap-2 mt-3">
            <select id="equipment-picker" class="rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">Seleccione equipo adicional...</option>
                @foreach ($equipment as $item)
                    <option value="{{ $item->id }}">{{ $item->internal_code }} — {{ $item->brand }} {{ $item->model }}</option>
                @endforeach
            </select>
            <button type="button" class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700"
                    @click="const sel = document.getElementById('equipment-picker'); const id = Number(sel.value); if (!id) { return; } rows.push(nextIndex); document.getElementById('new-equipment-' + nextIndex).value = id; nextIndex++; sel.value = '';">
                Agregar
            </button>
        </div>

        <template x-for="index in rows" :key="'new-'+index">
            <div class="border border-gray-200 rounded p-4 mt-3" x-data="{ itemCount: 0 }">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 uppercase">Equipo</label>
                        <select :id="'new-equipment-' + index" :name="'equipment[' + index + '][equipment_id]'" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                            @foreach ($equipment as $item)
                                <option value="{{ $item->id }}">{{ $item->internal_code }} — {{ $item->brand }} {{ $item->model }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 uppercase">Condición de ingreso *</label>
                        <input type="text" :name="'equipment[' + index + '][condition_in]'" required class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 uppercase">Observaciones</label>
                        <input type="text" :name="'equipment[' + index + '][observations]'" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <label class="text-xs font-medium text-gray-500 uppercase">Accesorios:</label>
                    <button type="button" class="text-xs text-blue-600 hover:underline" @click="itemCount++">+ Agregar</button>
                </div>
                <template x-for="itemIndex in itemCount" :key="index + '-' + itemIndex">
                    <div class="grid grid-cols-1 gap-2 mt-2 sm:grid-cols-2">
                        <input type="text" :name="'equipment[' + index + '][items][' + (itemIndex - 1) + '][name]'" placeholder="Nombre del accesorio"
                               class="rounded border border-gray-300 px-2 py-1.5 text-sm">
                        <input type="number" min="1" :name="'equipment[' + index + '][items][' + (itemIndex - 1) + '][quantity]'"
                               class="rounded border border-gray-300 px-2 py-1.5 text-sm">
                    </div>
                </template>
            </div>
        </template>
    </div>

    <div class="flex justify-end">
        <button class="rounded bg-green-600 px-6 py-2 text-sm text-white hover:bg-green-700">Guardar cambios</button>
    </div>
</form>
@endsection