@extends('layouts.app')
@section('title', 'Detecciones de inventario - '.config('app.name'))
@section('header-title', 'Detecciones de inventario')
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Fecha</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Identificador</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Responsable</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Identificar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($detections as $detection)
                    <tr>
                        <td class="px-4 py-2">{{ $detection->detected_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-2">
                            {{ $detection->raw_identifier ?: '—' }}
                            @if ($detection->equipment)
                                <span class="ml-2 rounded bg-green-100 px-2 py-0.5 text-xs text-green-700">{{ $detection->equipment->internal_code }}</span>
                            @else
                                <span class="ml-2 rounded bg-yellow-100 px-2 py-0.5 text-xs text-yellow-700">Sin identificar</span>
                            @endif
                        </td>
                        <td class="px-4 py-2">{{ $detection->equipment?->currentResponsibility?->user?->name ?? '—' }}</td>
                        <td class="px-4 py-2">
                            @if ($detection->equipment_id === null)
                                @can('update', $detection)
                                    <form method="POST" action="{{ route('inventory.detections.identify', $detection) }}" class="flex gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <input name="equipment_code" list="equipment-codes" required placeholder="Código interno"
                                               class="w-32 rounded border border-gray-300 px-2 py-1 text-xs">
                                        <button class="rounded bg-blue-600 px-2 py-1 text-xs text-white">Identificar</button>
                                    </form>
                                @endcan
                            @else
                                <span class="text-xs text-gray-400">Identificada</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Sin detecciones.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $detections->links() }}</div>
    </div>
    <div>
        @can('create', \App\Models\InventoryDetection::class)
            <form method="POST" action="{{ route('inventory.detections.store') }}" class="bg-white rounded-lg shadow p-6 space-y-3">
                @csrf
                <h3 class="font-semibold">Nueva detección</h3>
                <input name="raw_identifier" placeholder="Identificador detectado" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <select name="source" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @foreach (\App\Enums\DetectionSource::cases() as $source)
                        <option value="{{ $source->value }}">{{ $source->label() }}</option>
                    @endforeach
                </select>
                <select name="site_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Sin sede —</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}">{{ $site->name }}</option>
                    @endforeach
                </select>
                <textarea name="note" rows="3" placeholder="Nota" class="w-full rounded border border-gray-300 px-3 py-2 text-sm"></textarea>
                <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Registrar</button>
            </form>
        @endcan
    </div>
</div>
<datalist id="equipment-codes">
    @foreach ($equipment as $code)
        <option value="{{ $code }}">
    @endforeach
</datalist>
@endsection
