@extends('layouts.app')
@section('title', 'Red de equipos - '.config('app.name'))
@section('header-title', 'Red de equipos')
@section('content')
<a href="{{ route('equipment.index') }}" class="text-sm text-blue-600 hover:underline">← Volver a equipos</a>

<div class="mt-4 mb-4 rounded bg-gray-50 border border-gray-200 px-4 py-2 text-sm text-gray-700">
    Jerarquía de red (router → switch → AP). Cada nodo se vincula a un padre; el sistema
    rechaza vínculos que crearían ciclos y lo hace a nivel de servicio, no solo visual (F9-F).
</div>

@if ($tree->isEmpty())
    <div class="bg-white rounded-lg shadow p-8 text-center text-gray-500">
        No hay equipos raíz en la red. Vincula equipos desde sus tarjetas en el listado.
    </div>
@else
    <div class="space-y-3">
        @foreach ($tree as $node)
            @include('equipment._tree_node', ['node' => $node, 'equipment' => $equipment, 'level' => 0])
        @endforeach
    </div>
@endif
@endsection