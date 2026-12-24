@extends('layouts.app')
@section('title', 'Editar afiliación - '.config('app.name'))
@section('header-title', 'Editar afiliación · '.($affiliation->client?->displayName() ?? '#'.$affiliation->id))
@section('content')
<div class="mb-4 flex items-center gap-2">
    <a href="{{ route('affiliations.show', $affiliation) }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
</div>

<x-validation-summary entity="la afiliación" />

<form method="POST" action="{{ route('affiliations.update', $affiliation) }}">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-lg shadow p-6 space-y-6">
        <div class="rounded bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-800">
            Los campos <strong>cliente</strong>, <strong>plan</strong> y <strong>monto mensual</strong> no se editan aquí:
            el monto quedó <strong>congelado al contratar</strong> (D023) y el documento se deriva del cliente (D02).
            Para cambiar el plan se cancela esta afiliación y se crea una nueva.
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-700 mb-1">Cliente (no editable)</label>
                <div class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                    {{ $affiliation->client?->displayName() }}
                </div>
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Plan (no editable)</label>
                <div class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                    {{ $affiliation->plan?->name }}
                </div>
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Monto mensual congelado (D023)</label>
                <div class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                    $ {{ number_format($affiliation->monthly_amount, 2) }}
                </div>
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Documento de afiliación</label>
                <select name="document_type" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Mantener actual ({{ $affiliation->document_type ? strtoupper($affiliation->document_type) : 'sin documento' }}) —</option>
                    <option value="dni" @selected(old('document_type') === 'dni')>DNI</option>
                    <option value="cuit" @selected(old('document_type') === 'cuit')>CUIT</option>
                </select>
                <p class="text-xs text-gray-400 mt-1">Si se elige otra dimensión, el N.º se re-deriva del documento del cliente (D02).</p>
                @error('document_type')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Fecha de inicio *</label>
                <input type="date" name="start_date" value="{{ old('start_date', $affiliation->start_date?->toDateString()) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                @error('start_date')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Fecha de fin</label>
                <input type="date" name="end_date" value="{{ old('end_date', $affiliation->end_date?->toDateString()) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('end_date')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Frecuencia de facturación *</label>
                <select name="billing_frequency" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @foreach (\App\Enums\BillingFrequency::cases() as $freq)
                        <option value="{{ $freq->value }}" @selected(old('billing_frequency', $affiliation->billing_frequency->value) === $freq->value)>{{ $freq->label() }}</option>
                    @endforeach
                </select>
                <x-input-error field="billing_frequency" />
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Modo de cobro *</label>
                <select name="charging_mode" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @foreach (\App\Enums\ChargingMode::cases() as $mode)
                        <option value="{{ $mode->value }}" @selected(old('charging_mode', $affiliation->charging_mode->value) === $mode->value)>{{ $mode->label() }}</option>
                    @endforeach
                </select>
                <x-input-error field="charging_mode" />
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Día de facturación *</label>
                <input type="number" min="1" max="31" name="billing_day" value="{{ old('billing_day', $affiliation->billing_day) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('billing_day')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Dto. pronto pago (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="early_payment_discount_pct" value="{{ old('early_payment_discount_pct', $affiliation->early_payment_discount_pct) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Recargo por mora (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="late_surcharge_pct" value="{{ old('late_surcharge_pct', $affiliation->late_surcharge_pct) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm text-gray-700 mb-1">Notas</label>
            <textarea name="notes" rows="3" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('notes', $affiliation->notes) }}</textarea>
        </div>

        <div class="flex gap-2">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('affiliations.show', $affiliation) }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </div>
</form>
@endsection