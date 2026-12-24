@extends('layouts.app')
@section('title', 'Nuevo cargo - '.config('app.name'))
@section('header-title', 'Nuevo cargo')
@section('content')
<form method="POST" action="{{ route('financial.charges.store') }}">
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
                <input type="text" name="concept" value="{{ old('concept') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                @error('concept')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Vencimiento</label>
                <input type="date" name="due_date" value="{{ old('due_date') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('due_date')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Afiliación</label>
                <select name="affiliation_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Sin afiliación —</option>
                    @foreach ($affiliations as $affiliation)
                        <option value="{{ $affiliation->id }}" @selected(old('affiliation_id') == $affiliation->id)>
                            {{ $affiliation->client?->displayName() }} · {{ $affiliation->plan?->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Subtipo</label>
                <input type="text" name="subtype" value="{{ old('subtype') }}" placeholder="ej. membership_fee"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Período (año)</label>
                <input type="number" min="2000" max="2100" name="period_year" value="{{ old('period_year', now()->year) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Período (mes)</label>
                <input type="number" min="1" max="12" name="period_month" value="{{ old('period_month', now()->month) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="flex gap-2">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Crear cargo</button>
            <a href="{{ route('financial.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </div>
</form>
@endsection
