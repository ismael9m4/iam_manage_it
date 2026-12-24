@extends('layouts.app')
@section('title', 'Nueva organización - '.config('app.name'))
@section('header-title', 'Nueva organización')
@section('content')
<div class="bg-white rounded-lg shadow p-6 max-w-3xl">
    <form method="POST" action="{{ route('organizations.store') }}">
        @csrf
        <x-validation-summary entity="la organización" />
        @include('organizations._form')

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">Crear organización</button>
            <a href="{{ route('organizations.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </form>
</div>
@endsection