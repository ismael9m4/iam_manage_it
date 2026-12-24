@extends('layouts.app')
@section('title', 'Administración - '.config('app.name'))
@section('header-title', 'Administración')
@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    @can('viewAny', \App\Models\User::class)
        <a href="{{ route('administration.users.index') }}" class="bg-white rounded-lg shadow p-6 hover:shadow-md transition">
            <h2 class="text-lg font-semibold text-gray-800">Usuarios</h2>
            <p class="mt-2 text-sm text-gray-500">Alta, edición, activación/desactivación y asignación de roles.</p>
        </a>
    @endcan

    @if (auth()->user()->hasPermissionTo('administration.modules.update'))
        <a href="{{ route('administration.modules') }}" class="bg-white rounded-lg shadow p-6 hover:shadow-md transition">
            <h2 class="text-lg font-semibold text-gray-800">Módulos</h2>
            <p class="mt-2 text-sm text-gray-500">Habilitar / deshabilitar módulos del sistema.</p>
        </a>
    @endif
</div>
@endsection