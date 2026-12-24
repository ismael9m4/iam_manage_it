@extends('layouts.app')

@section('title', 'Dashboard - ' . config('app.name'))
@section('header-title', 'Dashboard')

@section('content')
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        @foreach ($cards as $card)
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 {{ $card['color'] }} rounded-full">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
                        <p class="text-2xl font-bold text-gray-800">{{ $card['value'] }}</p>
                        <p class="text-xs text-gray-500">{{ $card['extra'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($financial)
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <h2 class="text-lg font-semibold text-gray-800">Panel financiero</h2>
                <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-2">
                    <select name="range" class="border rounded px-3 py-1 text-sm">
                        <option value="today" @selected($range['start']->isToday() && $range['end']->isToday())>Hoy</option>
                        <option value="week" @selected(request('range') === 'week')>Esta semana</option>
                        <option value="month" @selected(request('range', 'month') === 'month')>Este mes</option>
                        <option value="year" @selected(request('range') === 'year')>Este año</option>
                        <option value="custom" @selected(request('range') === 'custom')>Personalizado</option>
                    </select>
                    @if (request('range') === 'custom')
                        <input type="date" name="from" value="{{ $range['start']->toDateString() }}"
                               class="border rounded px-3 py-1 text-sm">
                        <input type="date" name="to" value="{{ $range['end']->toDateString() }}"
                               class="border rounded px-3 py-1 text-sm">
                    @endif
                    <button type="submit" class="bg-gray-800 text-white text-sm px-4 py-1 rounded hover:bg-gray-900">
                        Aplicar
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="border rounded-lg p-4">
                    <p class="text-sm text-gray-500">Cobrado en el período</p>
                    <p class="text-xl font-bold text-green-600">$ {{ number_format($financial['cobrado'], 2) }}</p>
                    <p class="text-xs text-gray-500">{{ $financial['from']->format('d/m/Y') }} → {{ $financial['to']->format('d/m/Y') }}</p>
                </div>
                <div class="border rounded-lg p-4">
                    <p class="text-sm text-gray-500">Cargado en el período</p>
                    <p class="text-xl font-bold text-gray-800">$ {{ number_format($financial['cargado'], 2) }}</p>
                    <p class="text-xs text-gray-500">Facturación de cargos y débitos</p>
                </div>
                <div class="border rounded-lg p-4">
                    <p class="text-sm text-gray-500">Deuda pendiente total</p>
                    <p class="text-xl font-bold text-red-600">$ {{ number_format($financial['deudaPendiente'], 2) }}</p>
                    <p class="text-xs text-gray-500">{{ $financial['cargosPendientes'] }} cargos sin saldar</p>
                </div>
                <div class="border rounded-lg p-4">
                    <p class="text-sm text-gray-500">Saldo neto de cartera</p>
                    <p class="text-xl font-bold text-gray-800">$ {{ number_format($financial['saldoNeto'], 2) }}</p>
                    <p class="text-xs text-gray-500">Suma de movimientos (histórico)</p>
                </div>
            </div>

            @if ($recentMovements->isNotEmpty())
                <h3 class="text-md font-semibold text-gray-800 mt-8 mb-3">Últimos movimientos</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Concepto</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Importe</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($recentMovements as $movement)
                                <tr>
                                    <td class="px-4 py-2 text-sm text-gray-600">{{ $movement->occurred_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-2 text-sm">{{ $movement->client?->displayName() ?? '—' }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-600">{{ $movement->concept }}</td>
                                    <td class="px-4 py-2 text-sm text-right font-medium {{ (float) $movement->amount < 0 ? 'text-green-600' : 'text-gray-800' }}">
                                        {{ (float) $movement->amount < 0 ? '' : '+' }}$ {{ number_format(abs((float) $movement->amount), 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        @if ($recentServices->isNotEmpty())
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Servicios abiertos recientes</h2>
                <ul class="divide-y divide-gray-200">
                    @foreach ($recentServices as $service)
                        <li class="py-3 flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-800">{{ $service->number }}</p>
                                <p class="text-sm text-gray-500">{{ $service->client?->displayName() ?? 'Sin cliente' }}</p>
                            </div>
                            <span class="text-xs px-2 py-1 rounded bg-blue-100 text-blue-700">
                                {{ $service->status?->label() ?? $service->status }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Módulos disponibles</h2>
            <div class="grid grid-cols-1 gap-3">
                @foreach ($modules->where('key', '!=', 'dashboard') as $module)
                    {{-- Un módulo sin ruta index propia no debe tumbar el dashboard. --}}
                    @if ($user->hasPermissionTo($module->key . '.view') && \Illuminate\Support\Facades\Route::has($module->key . '.index'))
                        <a href="{{ route($module->key . '.index') }}"
                           class="block p-4 border rounded-lg hover:border-blue-500 hover:shadow transition">
                            <h3 class="font-medium text-gray-800">{{ $module->name }}</h3>
                            <p class="text-sm text-gray-500 mt-1">{{ $module->description }}</p>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
@endsection
