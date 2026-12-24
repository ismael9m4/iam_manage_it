@extends('layouts.app')
@section('title', 'Editar tipo de equipo - '.config('app.name'))
@section('header-title', 'Editar tipo de equipo')
@section('content')
<form method="POST" action="{{ route('affiliations.equipment-types.update', $equipmentType) }}">
    @csrf
    @method('PUT')
    <x-validation-summary entity="el tipo de equipo" />
    <div class="bg-white rounded-lg shadow p-6 max-w-lg space-y-4">
        <div>
            <label class="block text-sm text-gray-700 mb-1">Nombre *</label>
            <input type="text" name="name" value="{{ old('name', $equipmentType->name) }}"
                   class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            @error('name')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="active" value="1" @checked(old('active', $equipmentType->active))>
                <span>Activo</span>
            </label>
        </div>
        <div class="flex gap-2">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Guardar</button>
            <a href="{{ route('affiliations.equipment-types.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </div>
</form>
@endsection
