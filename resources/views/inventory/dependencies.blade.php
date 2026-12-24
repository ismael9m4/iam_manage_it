@extends('layouts.app')
@section('title', 'Mapa de dependencias - '.config('app.name'))
@section('header-title', 'Mapa de dependencias')
@section('content')
<form method="GET" action="{{ route('inventory.dependencies') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
    <label class="block text-xs text-gray-500">Sede
        <select name="site_id" class="mt-1 block rounded border border-gray-300 px-3 py-1 text-sm">
            <option value="">Todas</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected((string) ($filters['site_id'] ?? '') === (string) $site->id)>{{ $site->code }} · {{ $site->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="block text-xs text-gray-500">Activo (código interno)
        <input name="equipment" value="{{ $filters['equipment'] ?? '' }}" placeholder="EQ-0000001"
               class="mt-1 block rounded border border-gray-300 px-3 py-1 text-sm">
    </label>
    <button class="rounded bg-gray-800 px-4 py-1 text-sm text-white hover:bg-gray-900">Filtrar</button>
    @if (! empty($filters))
        <a href="{{ route('inventory.dependencies') }}" class="text-sm text-gray-500 underline">Limpiar</a>
    @endif
</form>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        {{-- Vista jerárquica: cada elemento y, debajo, aquello de lo que depende. --}}
        <div class="rounded-lg bg-white p-4 shadow" x-data="{ open: true }">
            <div class="mb-2 flex items-center justify-between">
                <h3 class="font-semibold">Qué depende de qué</h3>
                <button type="button" class="text-xs text-blue-600" @click="open = ! open" x-text="open ? 'Contraer' : 'Expandir'"></button>
            </div>
            @if ($truncated)
                <p class="mb-2 text-xs text-yellow-700">Se muestran las primeras {{ \App\Services\Inventory\InventoryService::GRAPH_MAX_EDGES }} relaciones; use los filtros para acotar.</p>
            @endif
            <div x-show="open">
                @forelse ($tree as $node)
                    @include('inventory._dependency_node', ['node' => $node, 'depth' => 0])
                @empty
                    <p class="py-4 text-center text-sm text-gray-500">Sin dependencias para los filtros elegidos.</p>
                @endforelse
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg bg-white shadow">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Origen (depende)</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Relación</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Destino</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Notas</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($dependencies as $dependency)
                        <tr>
                            <td class="px-4 py-2">{{ \App\Services\Inventory\InventoryService::nodeLabel($dependency->source_type, $dependency->source, (int) $dependency->source_id) }}</td>
                            <td class="px-4 py-2">{{ $dependency->kind?->label() }}</td>
                            <td class="px-4 py-2">{{ \App\Services\Inventory\InventoryService::nodeLabel($dependency->target_type, $dependency->target, (int) $dependency->target_id) }}</td>
                            <td class="px-4 py-2 text-gray-500">{{ \Illuminate\Support\Str::limit($dependency->notes, 60) }}</td>
                            <td class="px-4 py-2">
                                @can('delete', $dependency)
                                    <form method="POST" action="{{ route('inventory.dependencies.destroy', $dependency) }}" onsubmit="return confirm('¿Eliminar esta dependencia?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded bg-red-600 px-2 py-1 text-xs text-white">Eliminar</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Sin dependencias registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $dependencies->links() }}</div>
        </div>
    </div>
    <div>
        @can('create', \App\Models\Dependency::class)
            <form method="POST" action="{{ route('inventory.dependencies.store') }}" class="space-y-3 rounded-lg bg-white p-6 shadow">
                @csrf
                <h3 class="font-semibold">Nueva dependencia</h3>
                <p class="text-xs text-gray-500">El origen depende del destino. Use códigos: activo EQ-…, sede SIT-…, servicio o ticket TKT-….</p>
                @php($typeLabels = ['equipment' => 'Activo', 'site' => 'Sede', 'service' => 'Servicio', 'ticket' => 'Ticket'])
                @foreach (['source' => 'Origen', 'target' => 'Destino'] as $prefix => $label)
                    <div>
                        <label class="block text-xs text-gray-500">{{ $label }}</label>
                        <select name="{{ $prefix }}_type" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                            @foreach (\App\Http\Requests\StoreDependencyRequest::ALLOWED_TYPES as $type)
                                <option value="{{ $type }}" @selected(old($prefix.'_type') === $type)>{{ $typeLabels[$type] ?? ucfirst($type) }}</option>
                            @endforeach
                        </select>
                        <input name="{{ $prefix }}_ref" value="{{ old($prefix.'_ref') }}" required maxlength="64" placeholder="Código"
                               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                        @error($prefix.'_ref')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <select name="kind" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @foreach (\App\Enums\DependencyKind::cases() as $kind)
                        <option value="{{ $kind->value }}">{{ $kind->label() }}</option>
                    @endforeach
                </select>
                <textarea name="notes" rows="2" maxlength="2000" placeholder="Notas" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
                <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Registrar</button>
            </form>
        @endcan
    </div>
</div>
@endsection
