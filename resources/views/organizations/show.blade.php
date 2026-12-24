@extends('layouts.app')
@section('title', $organization->name.' - '.config('app.name'))
@section('header-title', $organization->name)
@section('content')
<div class="mb-4 flex gap-2 items-center">
    <a href="{{ route('organizations.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">← Organizaciones</a>
    @can('update', $organization)
        <a href="{{ route('organizations.edit', $organization) }}" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Editar</a>
    @endcan
    @can('delete', $organization)
        @if ($organization->users_count === 0)
            <form method="POST" action="{{ route('organizations.destroy', $organization) }}"
                  onsubmit="return confirm('¿Eliminar la organización {{ $organization->name }}?')">
                @csrf
                @method('DELETE')
                <button class="rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Eliminar</button>
            </form>
        @endif
    @endcan
</div>

@if ($organization->active)
    <div class="mb-4 rounded bg-green-50 border border-green-200 px-4 py-2 text-sm text-green-700">
        Esta es la organización activa: su nombre comercial y contacto aparecen en documentos, stickers y QR públicos.
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Identidad</h3>
        <dl class="text-sm space-y-2">
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Razón social</dt><dd class="min-w-0 break-words font-medium text-gray-900">{{ $organization->name }}</dd></div>
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Nombre comercial</dt><dd class="min-w-0 break-words font-medium text-gray-900">{{ $organization->trade_name ?? '—' }}</dd></div>
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">CUIT</dt><dd class="min-w-0 break-words font-medium text-gray-900">{{ $organization->tax_id ? \App\Services\DocumentNormalizer::mask($organization->tax_id) : '—' }}</dd></div>
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Estado</dt><dd class="min-w-0 break-words font-medium">{{ $organization->active ? 'Activa' : 'Inactiva' }}</dd></div>
        </dl>
    </div>
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Contacto</h3>
        <dl class="text-sm space-y-2">
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Teléfono</dt><dd class="min-w-0 break-words font-medium text-gray-900">{{ $organization->phone ?? '—' }}</dd></div>
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Email</dt><dd class="min-w-0 break-words font-medium text-gray-900">{{ $organization->email ?? '—' }}</dd></div>
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Web</dt><dd class="min-w-0 break-words font-medium text-gray-900">{{ $organization->website ?? '—' }}</dd></div>
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Dirección</dt><dd class="font-medium text-gray-900 text-right">
                {{ collect([$organization->address_street, $organization->address_city, $organization->address_province])->filter()->implode(', ') ?: '—' }}
            </dd></div>
        </dl>
    </div>
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Usuarios</h3>
        <p class="text-sm text-gray-600">{{ $organization->users_count }} usuario(s) asignados.</p>
        @if ($organization->users_count > 0)
            <p class="text-xs text-amber-600 mt-2">Reasigne estos usuarios antes de eliminar la organización.</p>
        @endif
    </div>
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Documentos</h3>
        <dl class="text-sm space-y-2">
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">QR contacto público</dt><dd class="min-w-0 break-words font-medium text-gray-900">{{ $organization->qr_public_contact ?? '—' }}</dd></div>
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Texto legal facturas</dt><dd class="min-w-0 break-words text-gray-600 text-right">{{ $organization->legal_text_invoice ? Str::limit($organization->legal_text_invoice, 80) : '—' }}</dd></div>
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Texto legal presupuestos</dt><dd class="min-w-0 break-words text-gray-600 text-right">{{ $organization->legal_text_budget ? Str::limit($organization->legal_text_budget, 80) : '—' }}</dd></div>
            <div class="flex flex-wrap justify-between gap-2"><dt class="shrink-0 text-gray-500">Texto legal garantías</dt><dd class="min-w-0 break-words text-gray-600 text-right">{{ $organization->legal_text_warranty ? Str::limit($organization->legal_text_warranty, 80) : '—' }}</dd></div>
        </dl>
    </div>
</div>
@endsection