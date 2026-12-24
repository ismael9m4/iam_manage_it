@extends('layouts.app')
@section('title', 'Cuenta corriente - '.config('app.name'))
@section('header-title', 'Cuenta corriente · '.$client->displayName())
@section('content')
<div class="mb-4 flex flex-wrap gap-2">
    @can('createCharge', \App\Models\FinancialMovement::class)
        <a href="{{ route('financial.charges.create', ['client_id' => $client->id]) }}"
           class="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">+ Cargo</a>
    @endcan
    @can('createPayment', \App\Models\FinancialMovement::class)
        <a href="{{ route('financial.payments.create', ['client_id' => $client->id]) }}"
           class="rounded bg-green-600 px-3 py-1.5 text-sm text-white hover:bg-green-700">+ Pago</a>
    @endcan
    @can('createCredit', \App\Models\FinancialMovement::class)
        <a href="{{ route('financial.credits.create', ['client_id' => $client->id]) }}"
           class="rounded bg-teal-600 px-3 py-1.5 text-sm text-white hover:bg-teal-700">+ Crédito</a>
    @endcan
    @can('createDebit', \App\Models\FinancialMovement::class)
        <a href="{{ route('financial.debits.create', ['client_id' => $client->id]) }}"
           class="rounded bg-orange-600 px-3 py-1.5 text-sm text-white hover:bg-orange-700">+ Débito</a>
    @endcan
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
    <div class="bg-white rounded-lg shadow p-4">
        <p class="text-xs font-semibold text-gray-500 uppercase">Saldo</p>
        <p class="text-2xl font-bold {{ $summary['saldo'] >= 0 ? 'text-red-600' : 'text-green-600' }}">
            $ {{ number_format($summary['saldo'], 2) }}
        </p>
    </div>
    <div class="bg-white rounded-lg shadow p-4">
        <p class="text-xs font-semibold text-gray-500 uppercase">Deuda real</p>
        <p class="text-2xl font-bold text-red-600">$ {{ number_format($summary['deudaReal'], 2) }}</p>
    </div>
    <div class="bg-white rounded-lg shadow p-4">
        <p class="text-xs font-semibold text-gray-500 uppercase">Crédito disponible</p>
        <p class="text-2xl font-bold text-green-600">$ {{ number_format($summary['creditoDisponible'], 2) }}</p>
    </div>
</div>

@can('allocatePayment', \App\Models\FinancialMovement::class)
    @if($availablePayments->isNotEmpty() && $openCharges->isNotEmpty())
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-3">Aplicar pago a cargo</h2>
            <form method="POST" action="{{ route('financial.allocations.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Pago (crédito)</label>
                    <select name="source_movement_id" class="rounded border border-gray-300 px-3 py-2 text-sm" required>
                        @foreach ($availablePayments as $p)
                            <option value="{{ $p->id }}">#{{ $p->id }} · {{ $p->concept }}</option>
                        @endforeach
                    </select>
                    @error('source_movement_id')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Cargo</label>
                    <select name="charge_movement_id" class="rounded border border-gray-300 px-3 py-2 text-sm" required>
                        @foreach ($openCharges as $c)
                            <option value="{{ $c->id }}">#{{ $c->id }} · {{ $c->concept }}</option>
                        @endforeach
                    </select>
                    @error('charge_movement_id')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Monto</label>
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}"
                           class="rounded border border-gray-300 px-3 py-2 text-sm" required>
                    @error('amount')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Asignar</button>
            </form>
        </div>
    @endif
@endcan

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Fecha</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Concepto</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Debe</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Haber</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Saldo</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($movements as $m)
                <tr>
                    <td class="px-4 py-2 text-gray-600 whitespace-nowrap">{{ \Carbon\Carbon::parse($m->occurred_at)->format('d/m/Y') }}</td>
                    <td class="px-4 py-2 text-gray-800">
                        {{ $m->concept }}
                        @if ($m->type)
                            <span class="ml-1 rounded px-1.5 py-0.5 text-xs bg-gray-100 text-gray-500">{{ $m->type }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right {{ (float) $m->amount > 0 ? 'text-red-600 font-medium' : 'text-gray-300' }}">
                        {{ (float) $m->amount > 0 ? '$ '.number_format((float) $m->amount, 2) : '' }}
                    </td>
                    <td class="px-4 py-2 text-right {{ (float) $m->amount < 0 ? 'text-green-600 font-medium' : 'text-gray-300' }}">
                        {{ (float) $m->amount < 0 ? '$ '.number_format(abs((float) $m->amount), 2) : '' }}
                    </td>
                    <td class="px-4 py-2 text-right font-semibold {{ (float) $m->running_balance >= 0 ? 'text-red-600' : 'text-green-600' }}">
                        $ {{ number_format((float) $m->running_balance, 2) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Sin movimientos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $movements->links() }}</div>
@endsection
