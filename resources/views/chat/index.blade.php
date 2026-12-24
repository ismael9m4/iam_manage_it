@extends('layouts.app')
@section('title', 'Google Chat - '.config('app.name'))
@section('header-title', 'Google Chat')
@section('content')
<div class="mb-4 flex items-center justify-between">
    <p class="text-sm text-gray-600">Identidades autorizadas para consultar y crear tickets. Comandos disponibles: escriba <code>ayuda</code> en el chat.</p>
    @can('create', \App\Models\ChatIdentity::class)
        <a href="{{ route('chat.create') }}" class="rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Vincular identidad</a>
    @endcan
</div>
<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">ID externo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Usuario interno</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Estado</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($identities as $identity)
                <tr>
                    <td class="px-4 py-2 font-medium">{{ $identity->external_user_id }}</td>
                    <td class="px-4 py-2">{{ $identity->user?->name ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $identity->client?->displayName() ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $identity->active ? 'Activa' : 'Inactiva' }}</td>
                    <td class="px-4 py-2 flex gap-2">
                        @can('update', $identity)
                            <form method="POST" action="{{ route('chat.toggle', $identity) }}">
                                @csrf
                                @method('PATCH')
                                <button class="rounded bg-blue-600 px-2 py-1 text-xs text-white">{{ $identity->active ? 'Desactivar' : 'Activar' }}</button>
                            </form>
                        @endcan
                        @can('delete', $identity)
                            <form method="POST" action="{{ route('chat.destroy', $identity) }}" onsubmit="return confirm('¿Desactivar esta identidad?');">
                                @csrf
                                @method('DELETE')
                                <button class="rounded bg-red-600 px-2 py-1 text-xs text-white">Baja</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No hay identidades vinculadas.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $identities->links() }}</div>
@endsection
