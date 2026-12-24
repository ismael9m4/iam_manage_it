@extends('layouts.app')
@section('title', 'Generación #'.$generation->id.' - '.config('app.name'))
@section('header-title', 'Generación #'.$generation->id)
@section('content')
<div class="bg-white rounded-lg shadow p-6">
    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div><dt class="text-gray-500">Fecha</dt><dd class="font-medium text-gray-900">{{ $generation->created_at->format('d/m/Y H:i') }}</dd></div>
        <div><dt class="text-gray-500">Tipo</dt><dd>{{ $generation->kindLabel() }}</dd></div>
        <div><dt class="text-gray-500">Solicitado por</dt><dd>{{ $generation->requester?->name ?? '—' }}</dd></div>
        <div><dt class="text-gray-500">Tamaño / Formato</dt><dd>{{ $generation->size_preset }} / {{ strtoupper($generation->output_format) }} ×{{ $generation->copies }}</dd></div>
        @if ($generation->template)
            <div class="sm:col-span-2"><dt class="text-gray-500">Plantilla</dt><dd>{{ $generation->template->name }}</dd></div>
        @endif
    </dl>

    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('qr_labels.download', [$generation, 'pdf']) }}" class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Descargar PDF</a>
        <a href="{{ route('qr_labels.download', [$generation, 'svg']) }}" class="rounded bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">Descargar SVG</a>
        <a href="{{ route('qr_labels.download', [$generation, 'png']) }}" class="rounded bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">Descargar PNG</a>
        <a href="{{ route('qr_labels.index') }}" class="text-sm text-gray-600 hover:underline self-center">Volver</a>
    </div>
</div>

<div class="mt-6 bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Equipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Marca / Modelo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">QR</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($generation->items as $item)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">{{ $item->equipment?->internal_code ?? $item->service?->number ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $item->equipment?->equipmentType?->name ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ trim(($item->equipment?->brand ?? '').' '.($item->equipment?->model ?? '')) ?: '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">
                        @if ($item->equipment?->qrIdentity)
                            <code class="bg-gray-100 px-1 rounded text-xs">{{ $item->equipment->qrIdentity->public_token }}</code>
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Sin ítems.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
