@extends('layouts.app')
@section('title', 'Reintegros - '.config('app.name'))
@section('header-title', 'Reintegros')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('financial.refunds.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cliente..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">Todos los estados</option>
            @foreach (\App\Enums\RefundStatus::cases() as $statusCase)
                <option value="{{ $statusCase->value }}" @selected(request('status') === $statusCase->value)>{{ $statusCase->label() }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Refund::class)
        <a href="{{ route('financial.refunds.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo reintegro</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Importe</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Motivo</th>
                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($refunds as $refund)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">{{ $refund->client?->displayName() }}</td>
                    <td class="px-4 py-2 text-right font-medium text-gray-900">$ {{ number_format((float) $refund->amount, 2) }}</td>
                    <td class="px-4 py-2 text-gray-600 max-w-xs truncate">{{ \App\Enums\RefundReasonCategory::tryFrom($refund->reason_category)?->label() ?? $refund->reason_category }}</td>
                    <td class="px-4 py-2 text-center">
                        <span class="rounded px-2 py-0.5 text-xs
                            @if($refund->status === 'executed') bg-green-100 text-green-700
                            @elseif($refund->status === 'approved') bg-blue-100 text-blue-700
                            @elseif(in_array($refund->status, ['rejected','cancelled'])) bg-red-100 text-red-700
                            @else bg-yellow-100 text-yellow-700 @endif">
                            {{ $refund->status->label() }}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-center whitespace-nowrap">
                        @can('approve', $refund)
                            <form method="POST" action="{{ route('financial.refunds.approve', $refund) }}" class="inline">
                                @csrf
                                <button class="rounded bg-blue-600 px-2 py-1 text-xs text-white hover:bg-blue-700">Aprobar</button>
                            </form>
                        @endcan
                        @can('execute', $refund)
                            <form method="POST" action="{{ route('financial.refunds.execute', $refund) }}" class="inline">
                                @csrf
                                <button class="rounded bg-green-600 px-2 py-1 text-xs text-white hover:bg-green-700">Ejecutar</button>
                            </form>
                        @endcan
                        @can('reject', $refund)
                            <form method="POST" action="{{ route('financial.refunds.reject', $refund) }}" class="inline">
                                @csrf
                                <input type="hidden" name="action" value="reject">
                                <button class="rounded bg-red-600 px-2 py-1 text-xs text-white hover:bg-red-700">Rechazar</button>
                            </form>
                        @endcan
                        @can('cancel', $refund)
                            <form method="POST" action="{{ route('financial.refunds.cancel', $refund) }}" class="inline">
                                @csrf
                                <input type="hidden" name="action" value="cancel">
                                <button class="rounded bg-gray-500 px-2 py-1 text-xs text-white hover:bg-gray-600">Cancelar</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No se encontraron reintegros.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $refunds->links() }}</div>
@endsection
