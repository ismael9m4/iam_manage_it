@extends('layouts.app')

@section('title', 'Búsqueda global - ' . config('app.name'))
@section('header-title', 'Búsqueda global')

@section('content')
    <form method="GET" action="{{ route('search') }}" class="bg-white rounded-lg shadow p-4 mb-6">
        <div class="flex gap-2">
            <input type="text" name="q" value="{{ $q }}" placeholder="Clientes, servicios, equipos, presupuestos…"
                   minlength="2" required class="flex-1 border rounded px-3 py-2 text-sm">
            <button type="submit" class="bg-gray-800 text-white text-sm px-4 py-2 rounded hover:bg-gray-900">
                Buscar
            </button>
        </div>
    </form>

    @if ($q !== '')
        @if ($results === [])
            <div class="bg-white rounded-lg shadow p-6 text-center text-sm text-gray-500">
                Sin resultados para “{{ $q }}”.
            </div>
        @else
            @foreach ($results as $group => $items)
                <div class="bg-white rounded-lg shadow p-4 mb-4">
                    <h2 class="text-sm font-semibold text-gray-600 uppercase mb-3">{{ $group }} ({{ count($items) }})</h2>
                    <ul class="divide-y divide-gray-200">
                        @foreach ($items as $item)
                            <li>
                                <a href="{{ $item['url'] }}" class="flex items-center justify-between py-2 hover:bg-gray-50 rounded px-2">
                                    <span class="font-medium text-gray-800">{{ $item['label'] }}</span>
                                    <span class="text-sm text-gray-500">{{ $item['sub'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        @endif
    @endif
@endsection