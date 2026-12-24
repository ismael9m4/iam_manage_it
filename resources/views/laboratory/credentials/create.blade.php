@extends('layouts.app')
@section('title', 'Nueva credencial - Laboratorio - '.config('app.name'))
@section('header-title', 'Nueva credencial de laboratorio')
@section('content')
<div class="mb-4">
    <a href="{{ route('laboratory.credentials.index') }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
</div>

<form method="POST" action="{{ route('laboratory.credentials.store') }}" class="max-w-xl bg-white rounded-lg shadow p-6 space-y-4">
    @csrf

    <div>
        <label class="block text-sm font-medium text-gray-700">Equipo *</label>
        <select name="equipment_id" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">Seleccione...</option>
            @foreach ($equipment as $item)
                <option value="{{ $item->id }}" @selected(old('equipment_id') == $item->id)>{{ $item->internal_code }} — {{ $item->brand }} {{ $item->model }}</option>
            @endforeach
        </select>
        @error('equipment_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Etiqueta *</label>
        <input type="text" name="label" required value="{{ old('label') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('label')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Usuario</label>
        <input type="text" name="username" value="{{ old('username') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('username')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Secreto *</label>
        <input type="password" name="secret" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('secret')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Notas</label>
        <textarea name="notes" rows="2" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
        @error('notes')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="flex justify-end">
        <button class="rounded bg-green-600 px-6 py-2 text-sm text-white hover:bg-green-700">Registrar credencial</button>
    </div>
</form>
@endsection