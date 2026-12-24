@extends('layouts.app')
@section('title', 'Equipo '.$equipment->internal_code.' - '.config('app.name'))
@section('header-title', 'Equipo '.$equipment->internal_code)
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Detalle --}}
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">{{ $equipment->equipmentType?->name }}</h2>
                    <p class="text-sm text-gray-500">{{ trim(($equipment->brand ?? '').' '.($equipment->model ?? '')) ?: 'Sin marca/modelo' }}</p>
                </div>
                <span class="rounded px-3 py-1 text-xs font-medium {{ $equipment->isTerminal() ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                    {{ $equipment->status?->label() }}
                </span>
            </div>
            <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div><dt class="text-gray-500">Código interno</dt><dd class="font-medium text-gray-900">{{ $equipment->internal_code }}</dd></div>
                <div><dt class="text-gray-500">Categoría</dt><dd>{{ $equipment->category ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">N° de serie</dt><dd>{{ $equipment->serial_number ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Año</dt><dd>{{ $equipment->year ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Adquisición</dt><dd>{{ optional($equipment->acquired_at)->toDateString() ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Condición</dt><dd>{{ $equipment->condition?->label() ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Propietario</dt><dd>{{ $equipment->ownerClient?->displayName() ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Sede</dt><dd>{{ $equipment->site?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Responsable vigente</dt><dd>{{ $equipment->currentResponsibility?->user?->name ?? 'Sin responsable' }}</dd></div>
                <div><dt class="text-gray-500">Ubicación</dt><dd>{{ $equipment->location_description ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-500">Notas</dt><dd class="whitespace-pre-line">{{ $equipment->notes ?? '—' }}</dd></div>
            </dl>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Atributos</h3>
            @if ($equipment->attributeValues->isEmpty())
                <p class="text-sm text-gray-500">Sin atributos registrados.</p>
            @else
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    @foreach ($equipment->attributeValues as $value)
                        @php
                            $v = $value->value;
                            $display = is_bool($v) ? ($v ? 'Sí' : 'No') : ($v ?? '—');
                        @endphp
                        <div><dt class="text-gray-500">{{ $value->definition?->label }}</dt><dd>{{ $display }}</dd></div>
                    @endforeach
                </dl>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Historial</h3>
            @if ($equipment->history->isEmpty())
                <p class="text-sm text-gray-500">Sin registros de actividad.</p>
            @else
                <ol class="border-l border-gray-200 ml-2 space-y-4">
                    @foreach ($equipment->history->sortByDesc('occurred_at') as $entry)
                        <li class="ml-4">
                            <p class="font-medium text-sm text-gray-900">{{ $entry->title }}</p>
                            <p class="text-xs text-gray-500">{{ $entry->occurred_at->format('d/m/Y H:i') }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>

    {{-- Acciones --}}
    <div class="space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Identidad QR</h3>
            @if ($equipment->qrIdentity)
                <div class="flex flex-col items-center">
                    {!! app(\App\Services\QrGraphicService::class)->svg($equipment->qrIdentity, 180) !!}
                    <p class="text-sm text-gray-700 mt-3">Token: <code class="inline-block max-w-full break-all bg-gray-100 px-1 rounded">{{ $equipment->qrIdentity->public_token }}</code></p>
                    <p class="text-sm text-gray-500 mt-1">Ruta: {{ $equipment->qrIdentity->url_path }}</p>
                    <div class="flex flex-wrap items-center gap-2 mt-3">
                        {{-- Descarga del MISMO QR visible arriba: no rota ni crea otro token. --}}
                        <a href="{{ route('equipment.qr.download', $equipment) }}"
                           download
                           class="inline-flex items-center gap-1 rounded bg-gray-800 px-3 py-1.5 text-xs text-white hover:bg-gray-900">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
                            </svg>
                            Descargar QR
                        </a>
                        @if ($equipment->qrIdentity->rotated_at)
                            <p class="w-full text-xs text-gray-400">Rotado el {{ $equipment->qrIdentity->rotated_at->format('d/m/Y H:i') }}</p>
                        @endif
                    </div>
                </div>
            @else
                <p class="text-sm text-gray-500">Sin identidad QR generada.</p>
            @endif
            @can('update', $equipment)
                <form method="POST" action="{{ route('equipment.qr.rotate', $equipment) }}" class="mt-3">
                    @csrf
                    <button class="rounded bg-gray-600 px-3 py-1.5 text-xs text-white hover:bg-gray-700">Rotar token</button>
                </form>
            @endcan
        </div>

        @if (!$equipment->isTerminal())
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-900 mb-3">Cambiar estado</h3>
                <form method="POST" action="{{ route('equipment.status', $equipment) }}">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="w-full rounded border border-gray-300 px-3 py-2 text-sm mb-2">
                        @foreach (\App\Enums\EquipmentStatus::cases() as $status)
                            @if ($status->value !== $equipment->status?->value)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endif
                        @endforeach
                    </select>
                    <input type="text" name="reason" placeholder="Motivo (obligatorio en bajas/ventas/pérdidas)"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm mb-2">
                    <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Aplicar</button>
                </form>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-900 mb-3">Ubicación</h3>
                <form method="POST" action="{{ route('equipment.location', $equipment) }}">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="location_description" value="{{ $equipment->location_description }}"
                           placeholder="Descripción de ubicación" class="w-full rounded border border-gray-300 px-3 py-2 text-sm mb-2">
                    <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Actualizar</button>
                </form>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Propietario</h3>
            <form method="POST" action="{{ route('equipment.owner', $equipment) }}">
                @csrf
                @method('PATCH')
                <select name="owner_client_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm mb-2">
                    <option value="">— Sin propietario —</option>
                    @foreach (\App\Models\Client::orderBy('company_name')->get() as $client)
                        <option value="{{ $client->id }}" @selected($equipment->owner_client_id == $client->id)>{{ $client->displayName() }}</option>
                    @endforeach
                </select>
                <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Asignar</button>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Responsable del activo</h3>
            <p class="text-sm text-gray-600 mb-3">
                Vigente: <span class="font-medium">{{ $equipment->currentResponsibility?->user?->name ?? 'Sin responsable' }}</span>
            </p>
            @can('inventory.update')
                <form method="POST" action="{{ route('equipment.responsible.assign', $equipment) }}" class="space-y-2">
                    @csrf
                    <select name="user_id" required class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                        <option value="">— Seleccionar responsable —</option>
                        @foreach ($responsibleUsers as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <input name="reason" placeholder="Motivo (opcional)" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <input name="change_number" placeholder="Cambio que lo autoriza (CHG-…, opcional)" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @error('change_number')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Asignar / reasignar</button>
                </form>
                @if ($equipment->currentResponsibility)
                    <form method="POST" action="{{ route('equipment.responsible.destroy', $equipment) }}" class="mt-2"
                          onsubmit="return confirm('¿Quitar el responsable vigente?');">
                        @csrf
                        @method('DELETE')
                        <button class="rounded bg-red-600 px-3 py-1.5 text-xs text-white hover:bg-red-700">Quitar responsable</button>
                    </form>
                @endif
            @endcan
            <p class="mt-3 text-xs text-gray-500">El historial de responsables es append-only: nunca se reescribe.</p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Sede</h3>
            <p class="text-sm text-gray-600 mb-3">Actual: <span class="font-medium">{{ $equipment->site ? $equipment->site->code.' · '.$equipment->site->name : 'Sin sede' }}</span></p>
            @can('inventory.update')
                <form method="POST" action="{{ route('equipment.site.update', $equipment) }}" class="space-y-2">
                    @csrf
                    @method('PATCH')
                    <select name="site_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                        <option value="">— Sin sede —</option>
                        @foreach ($sites as $siteOption)
                            <option value="{{ $siteOption->id }}" @selected($equipment->site_id === $siteOption->id)>{{ $siteOption->code }} · {{ $siteOption->name }}</option>
                        @endforeach
                    </select>
                    <input name="reason" required minlength="3" placeholder="Motivo (obligatorio)" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <input name="change_number" placeholder="Cambio que lo autoriza (CHG-…, opcional)" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @error('site_id')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Cambiar sede</button>
                </form>
            @endcan
            <p class="mt-3 text-xs text-gray-500">Cada cambio de sede queda auditado.</p>
        </div>

        @can('update', $equipment)
            <a href="{{ route('equipment.edit', $equipment) }}" class="block text-center rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Editar equipo</a>
        @endcan

        @if ($equipment->trashed())
            @can('restore', $equipment)
                <form method="POST" action="{{ route('equipment.restore', $equipment) }}">
                    @csrf
                    <button class="w-full rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">Restaurar equipo</button>
                </form>
            @endcan
        @else
            @can('delete', $equipment)
                <form method="POST" action="{{ route('equipment.destroy', $equipment) }}"
                      onsubmit="return confirm('¿Retirar este equipo de forma permanente?');">
                    @csrf
                    @method('DELETE')
                    <button class="w-full rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Eliminar equipo</button>
                </form>
            @endcan
@endif

        @include('qr_labels._attachments', [
            'attachments' => $equipment->attachments,
            'attachableType' => 'equipment',
            'attachableId' => $equipment->id,
        ])
    </div>
 </div>
 @endsection
