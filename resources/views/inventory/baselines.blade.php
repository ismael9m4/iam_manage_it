@extends('layouts.app')
@section('title', 'Inventario inicial - '.config('app.name'))
@section('header-title', 'Inventario inicial')
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Mes</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Sede</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Activos</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Con responsable</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($baselines as $baseline)
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ $baseline->month }}</td>
                        <td class="px-4 py-2">{{ $baseline->site?->name ?? 'Global' }}</td>
                        <td class="px-4 py-2">{{ $baseline->summary['equipment'] ?? 0 }}</td>
                        <td class="px-4 py-2">{{ $baseline->summary['with_responsible'] ?? 0 }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Sin inventarios iniciales.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $baselines->links() }}</div>
    </div>
    <div>
        @can('create', \App\Models\InventoryBaseline::class)
            <form method="POST" action="{{ route('inventory.baselines.store') }}" class="bg-white rounded-lg shadow p-6 space-y-3">
                @csrf
                <h3 class="font-semibold">Generar inventario inicial</h3>
                <p class="text-xs text-gray-500">Idempotente por mes y sede: repetirlo no duplica registros.</p>
                <input type="month" name="month" value="{{ old('month', now()->format('Y-m')) }}" required class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <select name="site_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Global —</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}">{{ $site->name }}</option>
                    @endforeach
                </select>
                @error('month') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Generar</button>
            </form>
        @endcan
    </div>
</div>
@endsection
