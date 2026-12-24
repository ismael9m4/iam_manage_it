@extends('layouts.app')
@section('title', 'Editar equipo - '.config('app.name'))
@section('header-title', 'Editar equipo '.$equipment->internal_code)
@section('content')
<form method="POST" action="{{ route('equipment.update', $equipment) }}" x-data="equipmentForm('{{ old('equipment_type_id', $equipment->equipment_type_id) }}')">
    @csrf
    @method('PUT')
    <x-validation-summary entity="el equipo" />
    <div class="bg-white rounded-lg shadow p-6 space-y-6 max-w-3xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-700 mb-1">Código interno</label>
                <input type="text" value="{{ $equipment->internal_code }}" disabled
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm bg-gray-50">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Tipo de equipo *</label>
                <select name="equipment_type_id" x-model="typeId" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                    <option value="">— Seleccionar —</option>
                    @foreach ($equipmentTypes as $type)
                        <option value="{{ $type->id }}" @selected($equipment->equipment_type_id == $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
                @error('equipment_type_id')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Categoría</label>
                <input type="text" name="category" value="{{ old('category', $equipment->category) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Marca</label>
                <input type="text" name="brand" value="{{ old('brand', $equipment->brand) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Modelo</label>
                <input type="text" name="model" value="{{ old('model', $equipment->model) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">N° de serie</label>
                <input type="text" name="serial_number" value="{{ old('serial_number', $equipment->serial_number) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Año</label>
                <input type="number" name="year" value="{{ old('year', $equipment->year) }}" min="1900"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Fecha de adquisición</label>
                <input type="date" name="acquired_at" value="{{ old('acquired_at', optional($equipment->acquired_at)->toDateString()) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Condición</label>
                <select name="condition" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Sin condición —</option>
                    @foreach (\App\Enums\EquipmentCondition::cases() as $cond)
                        <option value="{{ $cond->value }}" @selected(optional($equipment->condition)?->value == $cond->value)>{{ $cond->label() }}</option>
                    @endforeach
                </select>
                @error('condition')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Atributos dinámicos del tipo seleccionado --}}
            @foreach ($equipmentTypes as $type)
                <template x-if="typeId == '{{ $type->id }}'">
                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-gray-200 pt-4">
                        @foreach ($type->attributeDefinitions as $def)
                            @php
                                $current = $equipment->attributeValues->firstWhere('definition_id', $def->id);
                            @endphp
                            <div>
                                <label class="block text-sm text-gray-700 mb-1">{{ $def->label }}</label>
                                @if ($def->data_type->isEnum())
                                    <select name="attributes[{{ $def->id }}]" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">— Seleccionar —</option>
                                        @foreach ($def->options as $opt)
                                            <option value="{{ $opt->value }}" @selected(($current->value ?? '') == $opt->value)>{{ $opt->value }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="{{ $def->data_type->inputType() }}" name="attributes[{{ $def->id }}]"
                                           value="{{ $current->value ?? '' }}"
                                           @if ($def->required) required @endif
                                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                                @endif
                                <x-input-error field="attributes.{{ $def->id }}" />
                            </div>
                        @endforeach
                    </div>
                </template>
            @endforeach

            <div class="sm:col-span-2">
                <label class="block text-sm text-gray-700 mb-1">Notas</label>
                <textarea name="notes" rows="3" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('notes', $equipment->notes) }}</textarea>
            </div>
        </div>

        <div class="flex gap-2">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('equipment.show', $equipment) }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </div>
</form>

<script>
function equipmentForm(initial) {
    return { typeId: initial || '' };
}
</script>
@endsection
