@extends('layouts.app')
@section('title', 'Nuevo ingreso - Laboratorio - '.config('app.name'))
@section('header-title', 'Nuevo ingreso de laboratorio')
@section('content')
<div class="mb-4">
    <a href="{{ route('laboratory.index') }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
</div>

<form method="POST" action="{{ route('laboratory.store') }}" class="space-y-5" x-data="{ rows: [] }">
    @csrf

    <div class="bg-white rounded-lg shadow p-6 space-y-4">
        <h3 class="text-lg font-semibold text-gray-800">Datos del ingreso</h3>

        <div>
            <label class="block text-sm font-medium text-gray-700">Cliente *</label>
            <select name="client_id" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">Seleccione...</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->displayName() }}</option>
                @endforeach
            </select>
            @error('client_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Fecha/hora de ingreso</label>
            <input type="datetime-local" name="entry_datetime" value="{{ old('entry_datetime') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            @error('entry_datetime')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Problema informado</label>
            <textarea name="problem_report" rows="2" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('problem_report') }}</textarea>
            @error('problem_report')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Notas de ingreso</label>
            <textarea name="intake_notes" rows="2" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('intake_notes') }}</textarea>
            @error('intake_notes')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-lg font-semibold text-gray-800">Equipos *</h3>
            <div class="flex items-center gap-2">
                <select id="equipment-picker" class="rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">Seleccione equipo...</option>
                    @foreach ($equipment as $item)
                        <option value="{{ $item->id }}" data-label="{{ $item->internal_code }} — {{ $item->brand }} {{ $item->model }}">
                            {{ $item->internal_code }} — {{ $item->brand }} {{ $item->model }}
                        </option>
                    @endforeach
                </select>
                <button type="button" class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700" id="add-equipment-btn"
                        @click="const sel = document.getElementById('equipment-picker'); const id = Number(sel.value); if (!id || rows.includes(id)) { return; } rows.push(id); sel.value = '';">
                    Agregar
                </button>
            </div>
        </div>

        <template x-for="(equipmentId, index) in rows" :key="equipmentId">
            <div class="border border-gray-200 rounded p-4 mb-3" x-data="{ itemCount: 0 }">
                <div class="flex items-start justify-between gap-3">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 flex-1">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 uppercase">Equipo</label>
                            <select :name="'equipment[' + index + '][equipment_id]'" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm">
                                @foreach ($equipment as $item)
                                    <option :selected="equipmentId == {{ $item->id }}" value="{{ $item->id }}">{{ $item->internal_code }} — {{ $item->brand }} {{ $item->model }}</option>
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
                    <button type="button" class="text-red-600 hover:underline text-sm" @click="rows.splice(index, 1)">Quitar</button>
                </div>

                <div class="mt-3">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-medium text-gray-500 uppercase">Accesorios</label>
                        <button type="button" class="text-xs text-blue-600 hover:underline" @click="itemCount++">+ Agregar accesorio</button>
                    </div>
                    <template x-for="itemIndex in itemCount" :key="itemIndex">
                        <div class="grid grid-cols-1 gap-2 mt-2 items-center sm:grid-cols-3">
                            <input type="text" :name="'equipment[' + index + '][items][' + (itemIndex - 1) + '][name]'" placeholder="Nombre del accesorio"
                                   class="rounded border border-gray-300 px-2 py-1.5 text-sm">
                            <input type="number" min="1" value="1" :name="'equipment[' + index + '][items][' + (itemIndex - 1) + '][quantity]'"
                                   class="rounded border border-gray-300 px-2 py-1.5 text-sm">
                            <span class="text-xs text-gray-400">cantidad</span>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <p class="text-sm text-gray-500">Agregue al menos un equipo al ingreso.</p>
        @error('equipment')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="flex justify-end">
        <button class="rounded bg-green-600 px-6 py-2 text-sm text-white hover:bg-green-700">Registrar ingreso</button>
    </div>
</form>
@endsection