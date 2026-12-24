@extends('layouts.app')
@section('title', 'Inventario - '.config('app.name'))
@section('header-title', 'Inventario')
@section('content')
<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="date" name="from" value="{{ request('from') }}" class="rounded border border-gray-300 px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ request('to') }}" class="rounded border border-gray-300 px-3 py-2 text-sm">
        <select name="site_id" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Sedes —</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected(request('site_id') == $site->id)>{{ $site->name }}</option>
            @endforeach
        </select>
        <select name="responsible_user_id" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Responsables —</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected(request('responsible_user_id') == $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('inventory.detections') }}" class="rounded bg-gray-200 px-3 py-2 text-sm">Detecciones</a>
        <a href="{{ route('inventory.dependencies') }}" class="rounded bg-gray-200 px-3 py-2 text-sm">Dependencias</a>
        <a href="{{ route('inventory.baselines') }}" class="rounded bg-gray-200 px-3 py-2 text-sm">Inventario inicial</a>
        @can('reports.view')
            <a href="{{ route('reports.index', ['report' => 'inventory_coverage']) }}" class="rounded bg-gray-200 px-3 py-2 text-sm">Reporte</a>
        @endcan
    </div>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
    <div class="rounded-lg bg-white p-4 shadow">
        <p class="text-xs text-gray-500">Detectados</p><p class="text-xl font-semibold">{{ $coverage['total'] }}</p>
    </div>
    <div class="rounded-lg bg-white p-4 shadow">
        <p class="text-xs text-gray-500">Identificados</p><p class="text-xl font-semibold">{{ $coverage['identified'] }}</p>
    </div>
    <div class="rounded-lg bg-white p-4 shadow">
        <p class="text-xs text-gray-500">Cubiertos</p><p class="text-xl font-semibold">{{ $coverage['covered'] }}</p>
    </div>
    <div class="rounded-lg bg-white p-4 shadow">
        <p class="text-xs text-gray-500">Cobertura</p><p class="text-xl font-semibold">{{ number_format($coverage['percent'], 2) }}%</p>
    </div>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                @foreach (['Detectado','Origen','Cliente','Sede','Equipo','Responsable','Identificado','Cubierto','Identificador'] as $header)
                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($coverage['rows'] as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td class="px-4 py-2">{{ $cell ?: '—' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">Sin detecciones en el período.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<p class="mt-3 text-xs text-gray-500">Cobertura = detecciones con equipo identificado y responsable vigente / total de detecciones.</p>
@endsection
