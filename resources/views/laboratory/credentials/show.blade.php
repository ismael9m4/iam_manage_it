@extends('layouts.app')
@section('title', 'Credencial - Laboratorio - '.config('app.name'))
@section('header-title', 'Credencial de laboratorio')
@section('content')
<div class="mb-4 flex flex-wrap gap-2">
    <a href="{{ route('laboratory.credentials.index') }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
    @can('update', $credential)
        <a href="{{ route('laboratory.credentials.edit', $credential) }}" class="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">Editar</a>
    @endcan
    @can('reveal', $credential)
        <form method="POST" action="{{ route('laboratory.credentials.reveal', $credential) }}" class="inline">
            @csrf
            <button class="rounded bg-amber-500 px-3 py-1.5 text-sm text-white hover:bg-amber-600">Revelar credencial</button>
        </form>
    @endcan
</div>

<div class="max-w-xl bg-white rounded-lg shadow p-6 space-y-3 text-sm">
    <div><span class="text-gray-500">Equipo:</span> {{ $credential->equipment?->internal_code }} — {{ $credential->equipment?->brand }} {{ $credential->equipment?->model }}</div>
    <div><span class="text-gray-500">Etiqueta:</span> {{ $credential->label }}</div>
    <p class="text-xs text-gray-400 pt-2">Los valores almacenados están cifrados en reposo y sólo se muestran al revelar (permiso específico + auditoría).</p>
</div>
@endsection