@extends('layouts.app')
@section('title', 'Editar usuario - '.config('app.name'))
@section('header-title', 'Editar usuario')
@section('content')
<div class="mb-4">
    <a href="{{ route('administration.users.show', $user) }}" class="text-sm text-gray-500 hover:underline">← Volver al usuario</a>
</div>

<form method="POST" action="{{ route('administration.users.update', $user) }}" class="bg-white rounded-lg shadow p-6 space-y-4">
    @csrf
    @method('PUT')

    <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Nombre</label>
        <input id="name" name="name" value="{{ old('name', $user->name) }}" required
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="password" class="block text-sm font-medium text-gray-700">Nueva contraseña</label>
            <input id="password" type="password" name="password"
                   class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
            <p class="mt-1 text-xs text-gray-500">Dejar en blanco para conservar la actual.</p>
            @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirmar nueva contraseña</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="phone" class="block text-sm font-medium text-gray-700">Teléfono</label>
            <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}"
                   class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="organization_id" class="block text-sm font-medium text-gray-700">Organización</label>
            <select id="organization_id" name="organization_id" required
                    class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">Seleccionar...</option>
                @foreach ($organizations as $organization)
                    <option value="{{ $organization->id }}" @selected(old('organization_id', $user->organization_id) == $organization->id)>{{ $organization->name }}</option>
                @endforeach
            </select>
            @error('organization_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="active" value="1" @checked(old('active', $user->active)) class="rounded border-gray-300">
            Usuario activo
        </label>
        @error('active') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    @if ($canAssignRoles)
        <div>
            <p class="text-sm font-medium text-gray-700">Roles</p>
            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach ($roles as $role)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="roles[]" value="{{ $role->id }}"
                               @checked(in_array($role->id, old('roles', $user->roles->pluck('id')->all()))) class="rounded border-gray-300">
                        {{ $role->name }}
                    </label>
                @endforeach
            </div>
            @error('roles') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    @endif

    <div class="flex items-center gap-3">
        <button class="rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">Guardar cambios</button>
        <a href="{{ route('administration.users.show', $user) }}" class="text-sm text-gray-500 hover:underline">Cancelar</a>
    </div>
</form>
@endsection