@extends('layouts.app')
@section('title', 'Pagos - '.config('app.name'))
@section('header-title', 'Pagos')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('financial.payments.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cliente o concepto..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Referencia</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Concepto</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Importe</th>
                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Fecha</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($payments as $payment)
                <tr>
                    <td class="px-4 py-2 text-gray-600">{{ $payment->reference ?? '—' }}</td>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('financial.statement', $payment->client) }}" class="hover:text-blue-600">{{ $payment->client?->displayName() }}</a>
                    </td>
                    <td class="px-4 py-2 text-gray-800">{{ $payment->concept }}</td>
                    <td class="px-4 py-2 text-right font-medium text-green-600">$ {{ number_format((float) $payment->amount, 2) }}</td>
                    <td class="px-4 py-2 text-center text-gray-600">{{ \Carbon\Carbon::parse($payment->occurred_at)->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No se encontraron pagos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $payments->links() }}</div>
@endsection
