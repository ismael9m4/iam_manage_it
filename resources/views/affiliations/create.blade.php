@extends('layouts.app')
@section('title', 'Nueva afiliación - '.config('app.name'))
@section('header-title', 'Nueva afiliación')
@section('content')
@php
    // F9-C (D01/D05/D09): mapa por cliente con documentos ENMASCARADOS y disponibilidad.
    // Nunca se envía el valor completo al navegador.
    $clientDocuments = $clients->mapWithKeys(function ($client) {
        return [
            $client->id => [
                'type' => $client->type->value,
                'has_dni' => filled($client->dni),
                'has_cuit' => filled($client->cuit),
                'dni' => \App\Services\DocumentNormalizer::mask($client->dni),
                'cuit' => \App\Services\DocumentNormalizer::mask($client->cuit),
            ],
        ];
    });
@endphp
<form method="POST" action="{{ route('affiliations.store') }}" x-data="{
    client_id: {{ (int) old('client_id', request('client_id')) }},
    plan_id: {{ (int) old('plan_id') }},
    document_type: {{ json_encode(old('document_type')) }},
    __prices: @js($plans->mapWithKeys(fn ($p) => [$p->id => (float) $p->monthly_price])),
    __documents: @js($clientDocuments),
    get current() { return this.__documents[this.client_id] ?? null; },
    needsChoice() { const c = this.current; return !!c && c.type === 'person' && c.has_dni && c.has_cuit; },
    effectiveType() {
        const c = this.current;
        if (!c) return '';
        if (c.type === 'company') return 'cuit';
        if (this.needsChoice()) return this.document_type || 'dni';
        return c.has_dni ? 'dni' : 'cuit';
    },
    maskedDocument() {
        const c = this.current;
        if (!c) return '';
        const t = this.effectiveType();
        return t === 'cuit' ? (c.cuit ?? '') : (c.dni ?? '');
    },
    missingDocuments() {
        const c = this.current;
        return !!c && !c.has_dni && !c.has_cuit;
    }
}">
    @csrf

    <x-validation-summary entity="la afiliación" />

    <div class="bg-white rounded-lg shadow p-6 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-700 mb-1">Cliente *</label>
                <select name="client_id" x-model="client_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                    <option value="">— Seleccionar —</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" @selected(old('client_id', request('client_id')) == $client->id)>{{ $client->displayName() }}</option>
                    @endforeach
                </select>
                @error('client_id')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Plan *</label>
                <select name="plan_id" x-model="plan_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                    <option value="">— Seleccionar —</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} (${{ number_format($plan->monthly_price, 2) }})</option>
                    @endforeach
                </select>
                @error('plan_id')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Fecha de inicio *</label>
                <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required>
                @error('start_date')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Fecha de fin</label>
                <input type="date" name="end_date" value="{{ old('end_date') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('end_date')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Monto mensual congelado</label>
                <div class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                    $ <span x-text="__prices[plan_id] ? __prices[plan_id].toFixed(2) : '—'"></span>
                    <span class="text-xs text-gray-400">(se congela al contratar)</span>
                </div>
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Documento de afiliación *</label>
                <div class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600" x-show="current">
                    <template x-if="needsChoice()">
                        <div class="flex items-center gap-4 mb-1">
                            <label class="inline-flex items-center gap-1">
                                <input type="radio" name="document_type" value="dni" x-model="document_type">
                                DNI
                            </label>
                            <label class="inline-flex items-center gap-1">
                                <input type="radio" name="document_type" value="cuit" x-model="document_type">
                                CUIT
                            </label>
                        </div>
                    </template>
                    <template x-if="!needsChoice()">
                        <div class="mb-1">
                            <span x-text="effectiveType() === 'cuit' ? 'CUIT' : 'DNI'"></span>
                        </div>
                    </template>
                    <div>
                        Se usará: <span class="font-medium" x-text="maskedDocument() || '—'"></span>
                        <template x-if="missingDocuments()">
                            <span class="text-red-600 ml-1">El cliente no tiene DNI ni CUIT cargados.</span>
                        </template>
                    </div>
                </div>
                <p class="text-gray-500 text-sm" x-show="!current">Seleccioná un cliente para ver el documento.</p>
                {{-- D02 (F9-C): documento derivado del cliente; nunca se carga como texto libre. --}}
                <input type="hidden" name="document_type" :value="effectiveType()">
                @error('document_type')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Frecuencia de facturación *</label>
                <select name="billing_frequency" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @foreach (\App\Enums\BillingFrequency::cases() as $freq)
                        <option value="{{ $freq->value }}" @selected(old('billing_frequency', 'monthly') === $freq->value)>{{ $freq->label() }}</option>
                    @endforeach
                </select>
                <x-input-error field="billing_frequency" />
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Modo de cobro *</label>
                <select name="charging_mode" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @foreach (\App\Enums\ChargingMode::cases() as $mode)
                        <option value="{{ $mode->value }}" @selected(old('charging_mode', 'advance') === $mode->value)>{{ $mode->label() }}</option>
                    @endforeach
                </select>
                <x-input-error field="charging_mode" />
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Día de facturación *</label>
                <input type="number" min="1" max="31" name="billing_day" value="{{ old('billing_day', 1) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('billing_day')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Dto. pronto pago (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="early_payment_discount_pct" value="{{ old('early_payment_discount_pct') }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm text-gray-700 mb-1">Notas</label>
            <textarea name="notes" rows="3" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
        </div>

        <div class="flex gap-2">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Crear afiliación</button>
            <a href="{{ route('affiliations.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </div>
</form>
@endsection