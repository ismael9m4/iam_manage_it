@extends('layouts.app')
@section('title', $user->name.' - '.config('app.name'))
@section('header-title', $user->name)
@section('content')
<div class="mb-4 flex items-center justify-between gap-3">
    <a href="{{ route('administration.users.index') }}" class="text-sm text-gray-500 hover:underline">← Volver a usuarios</a>
    @can('update', $user)
        <a href="{{ route('administration.users.edit', $user) }}" class="rounded bg-amber-500 px-4 py-2 text-sm text-white hover:bg-amber-600">Editar</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow p-6">
    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
            <dt class="text-xs font-semibold text-gray-500 uppercase">Nombre</dt>
            <dd class="mt-1 text-gray-900">{{ $user->name }}</dd>
        </div>
        <div>
            <dt class="text-xs font-semibold text-gray-500 uppercase">Email</dt>
            <dd class="mt-1 text-gray-900">{{ $user->email }}</dd>
        </div>
        <div>
            <dt class="text-xs font-semibold text-gray-500 uppercase">Teléfono</dt>
            <dd class="mt-1 text-gray-900">{{ $user->phone ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-semibold text-gray-500 uppercase">Organización</dt>
            <dd class="mt-1 text-gray-900">{{ $user->organization?->name ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-semibold text-gray-500 uppercase">Estado</dt>
            <dd class="mt-1">
                <span class="rounded px-2 py-0.5 text-xs {{ $user->active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                    {{ $user->active ? 'Activo' : 'Inactivo' }}
                </span>
            </dd>
        </div>
        <div>
            <dt class="text-xs font-semibold text-gray-500 uppercase">Roles</dt>
            <dd class="mt-1">
                <div class="flex flex-wrap gap-1">
                    @forelse ($user->roles as $role)
                        <span class="rounded bg-blue-100 text-blue-700 px-2 py-0.5 text-xs">{{ $role->name }}</span>
                    @empty
                        <span class="text-gray-400 text-xs">Sin roles</span>
                    @endforelse
                </div>
            </dd>
        </div>
    </dl>
</div>

@can('update', $user)
    <div class="mt-6 bg-white rounded-lg shadow p-6 flex flex-col sm:flex-row gap-4 items-start sm:items-center">
        <form method="POST" action="{{ route('administration.users.send-password-reset', $user) }}">
            @csrf
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                Enviar enlace de restablecimiento de contraseña
            </button>
        </form>

        @if (auth()->user()->id !== $user->id)
            <form method="POST" action="{{ route('administration.users.toggle-active', $user) }}">
                @csrf
                @method('PATCH')
                <button class="rounded px-4 py-2 text-sm text-white {{ $user->active ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' }}">
                    {{ $user->active ? 'Desactivar usuario' : 'Reactivar usuario' }}
                </button>
            </form>
        @else
            <p class="text-sm text-gray-500">No puedes desactivar tu propio usuario.</p>
        @endif
    </div>
@endcan
@endsection