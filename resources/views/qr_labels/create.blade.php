@extends('layouts.app')
@section('title', 'Generar etiquetas - '.config('app.name'))
@section('header-title', 'Generar etiquetas')
@section('content')
<form method="POST" action="{{ route('qr_labels.store') }}">
    @csrf
    <div class="bg-white rounded-lg shadow p-6 space-y-6 max-w-3xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-700 mb-1">Tipo de etiqueta *</label>
                <select name="kind" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                    @foreach ($kinds as $kind)
                        <option value="{{ $kind->value }}" @selected(old('kind') === $kind->value)>{{ $kind->label() }}</option>
                    @endforeach
                </select>
                @error('kind')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Plantilla (opcional)</label>
                <select name="template_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Sin plantilla —</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}" @selected(old('template_id') == $template->id)>
                            {{ $template->name }} ({{ $template->kindLabel() }})
                        </option>
                    @endforeach
                </select>
                @error('template_id')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Tamaño *</label>
                <select name="size_preset" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                    @foreach ($presets as $preset)
                        <option value="{{ $preset->value }}" @selected(old('size_preset', 'medium') === $preset->value)>{{ $preset->label() }}</option>
                    @endforeach
                </select>
                @error('size_preset')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Formato de salida *</label>
                <select name="output_format" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                    @foreach ($formats as $format)
                        <option value="{{ $format->value }}" @selected(old('output_format', 'pdf') === $format->value)>{{ $format->label() }}</option>
                    @endforeach
                </select>
                @error('output_format')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Copias *</label>
                <input type="number" name="copies" min="1" max="99" value="{{ old('copies', 1) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                @error('copies')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label class="block text-sm text-gray-700 mb-2">Equipos (uno o más) *</label>
            <div class="border border-gray-200 rounded max-h-64 overflow-y-auto divide-y divide-gray-100">
                @forelse ($equipment as $item)
                    <label class="flex items-center gap-3 px-3 py-2 text-sm cursor-pointer hover:bg-gray-50">
                        <input type="checkbox" name="equipment_ids[]" value="{{ $item->id }}"
                               @checked(in_array($item->id, old('equipment_ids', []), true))>
                        <span class="font-medium text-gray-900">{{ $item->internal_code }}</span>
                        <span class="text-gray-500">{{ $item->equipmentType?->name }} — {{ trim(($item->brand ?? '').' '.($item->model ?? '')) ?: 'Sin marca/modelo' }}</span>
                    </label>
                @empty
                    <p class="px-3 py-2 text-sm text-gray-400">No hay equipos registrados.</p>
                @endforelse
            </div>
            @error('equipment_ids')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="flex items-center gap-3">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Generar y descargar</button>
            <a href="{{ route('qr_labels.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
        </div>
    </div>
</form>
@endsection