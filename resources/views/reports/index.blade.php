@extends('layouts.app')

@section('title', 'Reportes - ' . config('app.name'))
@section('header-title', 'Reportes')

@section('content')
    @if (! $definition)
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Reportes disponibles</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($definitions as $def)
                <a href="{{ route('reports.index', ['report' => $def->key]) }}"
                   class="block p-4 bg-white rounded-lg shadow border hover:border-blue-500 hover:shadow transition">
                    <h3 class="font-medium text-gray-800">{{ $def->title }}</h3>
                    <p class="text-sm text-gray-500 mt-1">{{ $def->description }}</p>
                </a>
            @endforeach
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">{{ $definition->title }}</h2>
                <p class="text-sm text-gray-500">{{ $definition->description }}</p>
            </div>
            <a href="{{ route('reports.index') }}" class="text-sm text-blue-600 hover:underline">← Todos los reportes</a>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="bg-white rounded-lg shadow p-4 mb-4">
            <input type="hidden" name="report" value="{{ $definition->key }}">
            <div class="flex flex-wrap items-end gap-3">
                @if (array_key_exists('from', $report['filters']))
                    <label class="block text-xs text-gray-500">Desde
                        <input type="date" name="from" value="{{ $report['filters']['from']?->toDateString() ?? '' }}"
                               class="block border rounded px-3 py-1 text-sm mt-1">
                    </label>
                @endif
                @if (array_key_exists('to', $report['filters']))
                    <label class="block text-xs text-gray-500">Hasta
                        <input type="date" name="to" value="{{ $report['filters']['to']?->toDateString() ?? '' }}"
                               class="block border rounded px-3 py-1 text-sm mt-1">
                    </label>
                @endif
                @if (isset($report['filters']['status']) && $report['filters']['status'] !== null)
                    <label class="block text-xs text-gray-500">Estado
                        <input type="text" name="status" value="{{ $report['filters']['status'] === 'all' || ! is_string($report['filters']['status']) ? '' : $report['filters']['status'] }}"
                               placeholder="all" class="block border rounded px-3 py-1 text-sm mt-1">
                    </label>
                @endif
                @if (array_key_exists('month', $report['filters']))
                    <label class="block text-xs text-gray-500">Mes
                        <input type="month" name="month" value="{{ $report['filters']['month'] }}"
                               class="block border rounded px-3 py-1 text-sm mt-1">
                    </label>
                @endif
                @if (array_key_exists('site_id', $report['filters']))
                    <label class="block text-xs text-gray-500">Sede
                        <select name="site_id" class="block border rounded px-3 py-1 text-sm mt-1">
                            <option value="">Todas</option>
                            @foreach (\App\Models\Site::orderBy('name')->get(['id', 'code', 'name']) as $siteOption)
                                <option value="{{ $siteOption->id }}" @selected((string) $report['filters']['site_id'] === (string) $siteOption->id)>{{ $siteOption->code }} · {{ $siteOption->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @if (array_key_exists('client_id', $report['filters']))
                    <label class="block text-xs text-gray-500">Cliente (ID)
                        <input type="number" min="1" name="client_id" value="{{ $report['filters']['client_id'] }}"
                               class="block border rounded px-3 py-1 text-sm mt-1 w-28">
                    </label>
                @endif
                @if (array_key_exists('responsible_user_id', $report['filters']))
                    <label class="block text-xs text-gray-500">Responsable
                        <select name="responsible_user_id" class="block border rounded px-3 py-1 text-sm mt-1">
                            <option value="">Todos</option>
                            @foreach (\App\Models\User::where('active', true)->orderBy('name')->get(['id', 'name']) as $userOption)
                                <option value="{{ $userOption->id }}" @selected((string) $report['filters']['responsible_user_id'] === (string) $userOption->id)>{{ $userOption->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @if (isset($report['filters']['q']))
                    <label class="block text-xs text-gray-500">Buscar
                        <input type="text" name="q" value="{{ $report['filters']['q'] }}"
                               class="block border rounded px-3 py-1 text-sm mt-1">
                    </label>
                @endif
                <button type="submit" class="bg-gray-800 text-white text-sm px-4 py-1 rounded hover:bg-gray-900">
                    Filtrar
                </button>
            </div>
        </form>

        @include('reports._summary', ['report' => $report])

        <div class="bg-white rounded-lg shadow overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        @foreach ($report['headers'] as $header)
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($report['rows'] as $row)
                        <tr class="hover:bg-gray-50">
                            @foreach ($row as $cell)
                                <td class="px-4 py-2 text-sm text-gray-700">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['headers']) }}" class="px-4 py-6 text-center text-sm text-gray-500">
                                Sin resultados para los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @php
            $params = array_merge(request()->query(), ['report' => $definition->key]);
            unset($params['format']);
        @endphp
        <div class="flex gap-2 mt-4">
            <a href="{{ route('reports.export', array_merge($params, ['format' => 'csv'])) }}"
               class="inline-block bg-green-600 text-white text-sm px-4 py-2 rounded hover:bg-green-700">
                Exportar CSV
            </a>
            <a href="{{ route('reports.export', array_merge($params, ['format' => 'pdf'])) }}"
               class="inline-block bg-red-600 text-white text-sm px-4 py-2 rounded hover:bg-red-700">
                Exportar PDF
            </a>
        </div>
    @endif
@endsection
