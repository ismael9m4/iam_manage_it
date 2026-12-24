@extends('layouts.app')
@section('title', 'Presupuestos - '.config('app.name'))
@section('header-title', 'Presupuestos')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('budgets.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar PRE-..."
               class="rounded border border-gray-300 px-3 py-2 text-sm">
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Estado —</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') == $status)>{{ \App\Enums\BudgetStatus::from($status)->label() }}</option>
            @endforeach
        </select>
        <select name="client_id" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Cliente —</option>
            @foreach ($clients as $client)
                <option value="{{ $client->id }}" @selected(request('client_id') == $client->id)>{{ $client->displayName() }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Budget::class)
        <a href="{{ route('budgets.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo presupuesto</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Número</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Emisión</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Total</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($budgets as $budget)
                <tr>
                    <td class="px-4 py-2 text-gray-900 font-medium">{{ $budget->number }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $budget->client?->displayName() }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $budget->issue_date?->format('d/m/Y') }}</td>
                    <td class="px-4 py-2 text-right text-gray-900">{{ number_format((float) $budget->total, 2, ',', '.') }} {{ $budget->currency ?? '' }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $budget->status->isTerminal() ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                            {{ $budget->status->label() }}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">
                        <a href="{{ route('budgets.show', $budget) }}" class="text-blue-600 hover:underline">Ver</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron presupuestos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $budgets->links() }}</div>
@endsection
