@extends('layouts.app')
@section('title', 'Nuevo equipo - '.config('app.name'))
@section('header-title', 'Nuevo equipo')
@section('content')
<form method="POST" action="{{ route('equipment.store') }}" x-data="equipmentForm('{{ old('equipment_type_id') }}')">
    @csrf
    <x-validation-summary entity="el equipo" />
    <div class="bg-white rounded-lg shadow p-6 space-y-6 max-w-3xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-700 mb-1">Tipo de equipo *</label>
                <select name="equipment_type_id" x-model="typeId" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                    <option value="">— Seleccionar —</option>
                    @foreach ($equipmentTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
                @error('equipment_type_id')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Categoría</label>
                <input type="text" name="category" value="{{ old('category') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Marca</label>
                <input type="text" name="brand" value="{{ old('brand') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Modelo</label>
                <input type="text" name="model" value="{{ old('model') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">N° de serie</label>
                <input type="text" name="serial_number" value="{{ old('serial_number') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Año</label>
                <input type="number" name="year" value="{{ old('year') }}" min="1900"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Fecha de adquisición</label>
                <input type="date" name="acquired_at" value="{{ old('acquired_at') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Propietario</label>
                <select name="owner_client_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Sin propietario —</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" @selected(old('owner_client_id') == $client->id)>{{ $client->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Condición</label>
                <select name="condition" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Sin condición —</option>
                    @foreach (\App\Enums\EquipmentCondition::cases() as $cond)
                        <option value="{{ $cond->value }}" @selected(old('condition') == $cond->value)>{{ $cond->label() }}</option>
                    @endforeach
                </select>
                @error('condition')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm text-gray-700 mb-1">Ubicación (descriptiva)</label>
                <input type="text" name="location_description" value="{{ old('location_description') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('location_description')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Atributos dinámicos del tipo seleccionado --}}
            @foreach ($equipmentTypes as $type)
                <template x-if="typeId == '{{ $type->id }}'">
                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-gray-200 pt-4">
                        @foreach ($type->attributeDefinitions as $def)
                            <div>
                                <label class="block text-sm text-gray-700 mb-1">{{ $def->label }}</label>
                                @if ($def->data_type->isEnum())
                                    <select name="attributes[{{ $def->id }}]" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">— Seleccionar —</option>
                                        @foreach ($def->options as $opt)
                                            <option value="{{ $opt->value }}" @selected(optional(old('attributes'))[$def->id] ?? '' == $opt->value)>{{ $opt->value }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="{{ $def->data_type->inputType() }}" name="attributes[{{ $def->id }}]"
                                           value="{{ optional(old('attributes'))[$def->id] ?? '' }}"
                                           @if ($def->required) required @endif
                                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                                @endif
                                <x-input-error field="attributes.{{ $def->id }}" />
                            </div>
                        @endforeach
                        @if ($type->attributeDefinitions->isEmpty())
                            <p class="text-gray-500 text-sm sm:col-span-2">Este tipo no tiene atributos definidos.</p>
                        @endif
                    </div>
                </template>
            @endforeach

            <div class="sm:col-span-2">
                <label class="block text-sm text-gray-700 mb-1">Notas</label>
                <textarea name="notes" rows="3" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="flex gap-2">
            <button class="rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">Registrar equipo</button>
            <a href="{{ route('equipment.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </div>
</form>

<script>
function equipmentForm(initial) {
    return { typeId: initial || '' };
}
</script>
@endsection
