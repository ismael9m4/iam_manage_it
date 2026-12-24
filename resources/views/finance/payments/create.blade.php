@extends('layouts.app')
@section('title', 'Nuevo pago - '.config('app.name'))
@section('header-title', 'Nuevo pago')
@section('content')
<form method="POST" action="{{ route('financial.payments.store') }}">
    @csrf
    <div class="bg-white rounded-lg shadow p-6 space-y-6 max-w-2xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-700 mb-1">Cliente *</label>
                <select name="client_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                    <option value="">— Seleccionar —</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" @selected(old('client_id', request('client_id')) == $client->id)>{{ $client->displayName() }}</option>
                    @endforeach
                </select>
                @error('client_id')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Importe *</label>
                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                @error('amount')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Concepto *</label>
                <input type="text" name="concept" value="{{ old('concept', 'Pago a cuenta') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                @error('concept')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Fecha</label>
                <input type="date" name="occurred_at" value="{{ old('occurred_at', now()->toDateString()) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Método de pago</label>
                <select name="payment_method_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Sin método —</option>
                    @foreach ($methods as $method)
                        <option value="{{ $method->id }}" @selected(old('payment_method_id') == $method->id)>{{ $method->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex gap-2">
            <button class="rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">Registrar pago</button>
            <a href="{{ route('financial.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </div>
</form>
@endsection
