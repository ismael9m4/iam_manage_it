@extends('layouts.app')
@section('title', 'Nuevo caso - '.config('app.name'))
@section('header-title', 'Nuevo caso')
@section('content')
<form method="POST" action="{{ route('cases.store') }}" class="bg-white rounded-lg shadow p-6 space-y-4">
    @csrf
    <div>
        <label for="client_id" class="block text-sm font-medium">Cliente *</label>
        <select id="client_id" name="client_id" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Seleccionar —</option>
            @foreach ($clients as $client)
                <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->displayName() }}</option>
            @endforeach
        </select>
        @error('client_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="title" class="block text-sm font-medium">Título *</label>
        <input id="title" name="title" value="{{ old('title') }}" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="priority" class="block text-sm font-medium">Prioridad</label>
        <input id="priority" name="priority" value="{{ old('priority') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="description" class="block text-sm font-medium">Descripción</label>
        <textarea id="description" name="description" rows="4" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
    </div>
    <div class="flex gap-2">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Crear caso</button>
        <a href="{{ route('cases.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm">Cancelar</a>
    </div>
</form>
@endsection
