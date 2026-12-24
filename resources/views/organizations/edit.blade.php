@extends('layouts.app')
@section('title', 'Editar organización - '.config('app.name'))
@section('header-title', 'Editar organización')
@section('content')
<div class="mb-4">
    <a href="{{ route('organizations.show', $organization) }}" class="inline-block rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">← Volver al detalle</a>
</div>
<div class="bg-white rounded-lg shadow p-6 max-w-3xl">
    <form method="POST" action="{{ route('organizations.update', $organization) }}">
        @csrf
        @method('PUT')
        <x-validation-summary entity="la organización" />
        @include('organizations._form')

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Guardar cambios</button>
            <a href="{{ route('organizations.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </form>
</div>
@endsection