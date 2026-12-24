@extends('layouts.app')
@section('title', 'Editar sede '.$site->code.' - '.config('app.name'))
@section('header-title', 'Editar sede '.$site->code)
@section('content')
<form method="POST" action="{{ route('sites.update', $site) }}" class="bg-white rounded-lg shadow p-6 space-y-4">
    @csrf
    @method('PUT')
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="code" class="block text-sm font-medium">Código</label>
            {{-- Sin name: el código no se envía ni se modifica (identidad de la sede). --}}
            <input id="code" value="{{ $site->code }}" disabled class="mt-1 w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500">
        </div>
        <div>
            <label for="name" class="block text-sm font-medium">Nombre *</label>
            <input id="name" name="name" value="{{ old('name', $site->name) }}" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <div>
        <label for="address" class="block text-sm font-medium">Dirección</label>
        <input id="address" name="address" value="{{ old('address', $site->address) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
    </div>
    <input type="hidden" name="active" value="0">
    <label class="inline-flex items-center gap-2 text-sm">
        <input type="checkbox" name="active" value="1" @checked(old('active', $site->active)) class="rounded"> Sede activa
    </label>
    <div class="flex gap-2">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Guardar</button>
        <a href="{{ route('sites.show', $site) }}" class="rounded bg-gray-200 px-4 py-2 text-sm">Cancelar</a>
    </div>
</form>
@endsection
