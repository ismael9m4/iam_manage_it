@extends('layouts.app')
@section('title', 'Cargos - '.config('app.name'))
@section('header-title', 'Cargos')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('financial.charges.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cliente o concepto..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('createCharge', \App\Models\FinancialMovement::class)
        <a href="{{ route('financial.charges.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo cargo</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Concepto</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Importe</th>
                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Vencimiento</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($charges as $charge)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('financial.statement', $charge->client) }}" class="hover:text-blue-600">{{ $charge->client?->displayName() }}</a>
                    </td>
                    <td class="px-4 py-2 text-gray-800">{{ $charge->concept }}</td>
                    <td class="px-4 py-2 text-right font-medium text-gray-900">$ {{ number_format((float) $charge->amount, 2) }}</td>
                    <td class="px-4 py-2 text-center">
                        <span class="rounded px-2 py-0.5 text-xs
                            @if($charge->status === 'paid') bg-green-100 text-green-700
                            @elseif($charge->status === 'partial') bg-yellow-100 text-yellow-700
                            @else bg-gray-100 text-gray-600 @endif">
                            {{ ucfirst($charge->status ?? 'pending') }}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-center text-gray-600">{{ optional($charge->due_date)->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No se encontraron cargos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $charges->links() }}</div>
@endsection
