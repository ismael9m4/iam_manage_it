@extends('layouts.app')
@section('title', 'Finanzas - '.config('app.name'))
@section('header-title', 'Finanzas')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('financial.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cliente..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Saldo</th>
                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($clients as $client)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('clients.show', $client) }}" class="hover:text-blue-600">{{ $client->displayName() }}</a>
                    </td>
                    <td class="px-4 py-2 text-right font-semibold {{ (float) $client->saldo >= 0 ? 'text-red-600' : 'text-green-600' }}">
                        $ {{ number_format((float) $client->saldo, 2) }}
                    </td>
                    <td class="px-4 py-2 text-center">
                        <a href="{{ route('financial.statement', $client) }}"
                           class="inline-block rounded bg-blue-600 px-3 py-1 text-xs text-white hover:bg-blue-700">Ver cuenta corriente</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 py-8 text-center text-gray-500">No se encontraron clientes.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $clients->links() }}</div>
@endsection
