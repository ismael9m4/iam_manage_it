@extends('layouts.app')
@section('title', 'Módulos - '.config('app.name'))
@section('header-title', 'Módulos')
@section('content')
<div class="mb-4">
    <a href="{{ route('administration.index') }}" class="text-sm text-gray-500 hover:underline">← Volver a Administración</a>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Módulo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Descripción</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Acción</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach ($modules as $module)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">{{ $module->name }}
                        <span class="ml-1 text-xs text-gray-400">{{ $module->key }}</span>
                    </td>
                    <td class="px-4 py-2 text-gray-700">{{ $module->description }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $module->enabled ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $module->enabled ? 'Habilitado' : 'Deshabilitado' }}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">
                        @if (in_array($module->key, $protected, true))
                            <span class="text-xs text-gray-400" title="Módulo crítico: no se puede desactivar desde este panel">Protegido</span>
                        @else
                            <form method="POST" action="{{ route('administration.modules.toggle', $module) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button class="rounded px-3 py-1.5 text-xs text-white {{ $module->enabled ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' }}">
                                    {{ $module->enabled ? 'Deshabilitar' : 'Habilitar' }}
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
