@extends('layouts.app')
@section('title', 'Nuevo turno - '.config('app.name'))
@section('header-title', 'Nuevo turno')
@section('content')
<form method="POST" action="{{ route('appointments.store') }}" class="max-w-2xl bg-white rounded-lg shadow p-6 space-y-5">
    @csrf

    <div>
        <label class="block text-sm font-medium text-gray-700">Servicio *</label>
        <select name="service_id" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">Seleccione...</option>
            @foreach ($services as $service)
                <option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>
                    {{ $service->number }} — {{ $service->client?->displayName() }}
                </option>
            @endforeach
        </select>
        @error('service_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700">Inicio *</label>
            <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required
                   class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            @error('starts_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">Fin (opcional)</label>
            <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}"
                   class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            @error('ends_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex items-center gap-3">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Programar turno</button>
        <a href="{{ route('appointments.index') }}" class="text-sm text-gray-600">Cancelar</a>
    </div>
</form>
@endsection