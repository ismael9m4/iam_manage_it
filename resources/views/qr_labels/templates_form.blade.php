@extends('layouts.app')
@section('title', ($template->exists ? 'Editar' : 'Nueva').' plantilla - '.config('app.name'))
@section('header-title', ($template->exists ? 'Editar' : 'Nueva').' plantilla')
@section('content')
<form method="POST" action="{{ $template->exists ? route('qr_labels.templates.update', $template) : route('qr_labels.templates.store') }}">
    @csrf
    @if ($template->exists)
        @method('PUT')
    @endif
    <div class="bg-white rounded-lg shadow p-6 space-y-6 max-w-2xl">
        <div>
            <label class="block text-sm text-gray-700 mb-1">Nombre *</label>
            <input type="text" name="name" value="{{ old('name', $template->name) }}" required
                   class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            @error('name')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm text-gray-700 mb-1">Tipo *</label>
            <select name="kind" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" @disabled($template->exists)>
                @foreach ($kinds as $kind)
                    <option value="{{ $kind->value }}" @selected(old('kind', $template->kind) === $kind->value)>{{ $kind->label() }}</option>
                @endforeach
            </select>
            @error('kind')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            @if ($template->exists)
                <p class="text-xs text-gray-400 mt-1">El tipo no cambia en la edición (consistencia de huella).</p>
            @endif
        </div>
        <div>
            <label class="block text-sm text-gray-700 mb-1">Campos visibles (layout)</label>
            <div class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                @php
                    $layout = $template->layout_config ?? (old('layout_config') ?? ['show_internal_code' => true]);
                @endphp
                @foreach (['show_internal_code' => 'Código interno', 'show_brand' => 'Marca / Modelo', 'show_organization' => 'Organización'] as $key => $label)
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="layout_config[{{ $key }}]" value="0">
                        <input type="checkbox" name="layout_config[{{ $key }}]" value="1" @checked(($layout[$key] ?? false) || ($layout[$key] ?? false) === 1)>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('layout_config')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm text-gray-700 mb-1">Activa</label>
            <input type="checkbox" name="active" value="1" @checked((bool) $template->active && ! old('active', false) || old('active'))>
        </div>
        <div class="flex items-center gap-3">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">{{ $template->exists ? 'Guardar cambios' : 'Crear plantilla' }}</button>
            <a href="{{ route('qr_labels.templates.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
        </div>
    </div>
</form>
@endsection