@extends('layouts.app')
@section('title', 'Plantillas de etiquetas - '.config('app.name'))
@section('header-title', 'Plantillas de etiquetas')
@section('content')
<div class="mb-4 flex items-center justify-between gap-3">
    <p class="text-sm text-gray-600">Plantillas de stickers para equipos.</p>
    <div class="flex gap-2">
        <a href="{{ route('qr_labels.index') }}" class="rounded bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">Generaciones</a>
        @can('create', \App\Models\LabelTemplate::class)
            <a href="{{ route('qr_labels.templates.create') }}" class="rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nueva plantilla</a>
        @endcan
    </div>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Nombre</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($templates as $template)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">{{ $template->name }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $template->kindLabel() }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $template->active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $template->active ? 'Activa' : 'Inactiva' }}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-right">
                        @can('update', $template)
                            <a href="{{ route('qr_labels.templates.edit', $template) }}" class="text-blue-600 hover:underline">Editar</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Sin plantillas.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
