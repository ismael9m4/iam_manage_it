@extends('layouts.app')
@section('title', 'Nueva sede - '.config('app.name'))
@section('header-title', 'Nueva sede')
@section('content')
<form method="POST" action="{{ route('sites.store') }}" class="bg-white rounded-lg shadow p-6 space-y-4">
    @csrf
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="code" class="block text-sm font-medium">Código (opcional)</label>
            <input id="code" name="code" value="{{ old('code') }}" placeholder="Se genera SIT-000001 si se deja vacío" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            @error('code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="client_id" class="block text-sm font-medium">Cliente</label>
            <select id="client_id" name="client_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin cliente —</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->displayName() }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div>
        <label for="name" class="block text-sm font-medium">Nombre *</label>
        <input id="name" name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="address" class="block text-sm font-medium">Dirección</label>
        <input id="address" name="address" value="{{ old('address') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
    </div>
    <div class="flex gap-2">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Crear sede</button>
        <a href="{{ route('sites.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm">Cancelar</a>
    </div>
</form>
@endsection
