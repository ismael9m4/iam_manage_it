@extends('layouts.app')
@section('title', 'Cliente - '.config('app.name'))
@section('header-title', $client->displayName())
@section('content')
<div class="mb-4 flex gap-2">
    @can('update', $client)
        <a href="{{ route('clients.edit', $client) }}" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Editar</a>
    @endcan
    @can('create', \App\Models\Affiliation::class)
        <a href="{{ route('affiliations.create', ['client_id' => $client->id]) }}" class="rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">Afiliar a un plan</a>
    @endcan
    <a href="{{ route('clients.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Volver</a>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-3">Datos del cliente</h3>
    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
        <div>
            <dt class="text-gray-500">Tipo</dt>
            <dd class="font-medium">{{ $client->isCompany() ? 'Empresa' : 'Persona' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Documento</dt>
            <dd class="font-medium">
                @if ($client->dni || $client->cuit)
                    @if ($client->dni)
                        DNI {{ \App\Services\DocumentNormalizer::mask($client->dni) }}
                    @endif
                    @if ($client->dni && $client->cuit)
                        <span class="text-gray-400">·</span>
                    @endif
                    @if ($client->cuit)
                        CUIT {{ \App\Services\DocumentNormalizer::mask($client->cuit) }}
                    @endif
                @else
                    —
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-gray-500">Email</dt>
            <dd class="font-medium">{{ $client->email ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Teléfono</dt>
            <dd class="font-medium">{{ $client->phone ?: $client->mobile ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Domicilio</dt>
            <dd class="font-medium">{{ collect([$client->address_street, $client->address_city, $client->address_province, $client->address_postal_code, $client->address_country])->filter()->implode(', ') ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Estado</dt>
            <dd><span class="rounded px-2 py-0.5 text-xs
                @if($client->status->value === 'active') bg-green-100 text-green-700
                @elseif($client->status->value === 'suspended') bg-yellow-100 text-yellow-700
                @else bg-gray-100 text-gray-600 @endif">{{ $client->status->label() }}</span></dd>
        </div>
    </dl>
</div>

@if ($client->contacts->isNotEmpty())
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-3">Contactos</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        @foreach ($client->contacts as $contact)
            <div class="border rounded p-3">
                <div class="font-medium">{{ $contact->name }} @if($contact->is_primary)<span class="text-xs text-blue-600">(principal)</span>@endif</div>
                @if($contact->role)<div class="text-gray-500">{{ $contact->role }}</div>@endif
                @if($contact->email)<div>{{ $contact->email }}</div>@endif
                @if($contact->phone)<div>{{ $contact->phone }}</div>@endif
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="bg-white rounded-lg shadow p-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-3">Afiliaciones</h3>
    @if ($client->affiliations->isEmpty())
        <p class="text-gray-500 text-sm">Este cliente no tiene afiliaciones activas.</p>
    @else
        {{-- Contenedor con scroll: la tabla no fuerza scroll horizontal de la página. --}}
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Plan</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Desde</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Monto mensual</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($client->affiliations as $affiliation)
                    <tr>
                        <td class="px-3 py-2">
                            <a href="{{ route('affiliations.show', $affiliation) }}" class="text-blue-600 hover:underline">
                                {{ $affiliation->plan?->name }}
                            </a>
                        </td>
                        <td class="px-3 py-2">{{ optional($affiliation->start_date)->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">$ {{ number_format($affiliation->monthly_amount, 2) }}</td>
                        <td class="px-3 py-2">
                            <span class="rounded px-2 py-0.5 text-xs bg-gray-100 text-gray-700">{{ $affiliation->status->label() }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    @endif
</div>

@can('delete', $client)
<div class="mt-6">
    <form method="POST" action="{{ route('clients.destroy', $client) }}" onsubmit="return confirm('¿Eliminar este cliente?')">
        @csrf
        @method('DELETE')
        <button class="rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Eliminar cliente</button>
    </form>
</div>
@endcan
@endsection
