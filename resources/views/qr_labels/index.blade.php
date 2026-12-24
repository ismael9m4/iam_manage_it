@extends('layouts.app')
@section('title', 'QR y Etiquetas - '.config('app.name'))
@section('header-title', 'QR y Etiquetas')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <p class="text-sm text-gray-600">Historial de generaciones de etiquetas (registro append-only).</p>
    @can('create', \App\Models\LabelGeneration::class)
        <a href="{{ route('qr_labels.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Generar etiquetas</a>
    @endcan
    @can('viewAny', \App\Models\LabelTemplate::class)
        <a href="{{ route('qr_labels.templates.index') }}" class="inline-block rounded bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">Plantillas</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Fecha</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Equipos</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tamaño / Formato</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Solicitado por</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($generations as $generation)
                <tr>
                    <td class="px-4 py-2 text-gray-700">
                        <a href="{{ route('qr_labels.show', $generation) }}" class="hover:text-blue-600">
                            {{ $generation->created_at->format('d/m/Y H:i') }}
                        </a>
                    </td>
                    <td class="px-4 py-2 text-gray-700">{{ $generation->kindLabel() }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $generation->items->count() }}</td>
                    <td class="px-4 py-2 text-gray-700">
                        {{ $generation->size_preset }} / {{ strtoupper($generation->output_format) }}
                        @if ($generation->copies > 1)
                            <span class="text-gray-500">×{{ $generation->copies }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-gray-700">{{ $generation->requester?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-gray-400">Sin generaciones registradas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="px-4 py-3 border-t border-gray-100">
        {{ $generations->links() }}
    </div>
</div>
@endsection
