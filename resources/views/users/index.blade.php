@extends('layouts.app')
@section('title', 'Usuarios - '.config('app.name'))
@section('header-title', 'Usuarios')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('administration.users.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Nombre, email..."
               class="w-full rounded border border-gray-300 px-3 py-2 text-sm sm:w-56">
        <select name="role" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">Todos los roles</option>
            @foreach ($roles as $role)
                <option value="{{ $role->name }}" @selected(request('role') === $role->name)>{{ $role->name }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">Todos los estados</option>
            <option value="active" @selected(request('status') === 'active')>Activo</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactivo</option>
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
        @if (request()->hasAny(['q', 'role', 'status']))
            <a href="{{ route('administration.users.index') }}" class="text-sm text-gray-500 hover:underline">Limpiar</a>
        @endif
    </form>
    @can('create', \App\Models\User::class)
        <a href="{{ route('administration.users.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo usuario</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Nombre</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Email</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Organización</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Roles</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($users as $user)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('administration.users.show', $user) }}" class="hover:text-blue-600">{{ $user->name }}</a>
                    </td>
                    <td class="px-4 py-2 text-gray-700">{{ $user->email }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $user->organization?->name ?? '—' }}</td>
                    <td class="px-4 py-2">
                        <div class="flex flex-wrap gap-1">
                            @forelse ($user->roles as $role)
                                <span class="rounded bg-blue-100 text-blue-700 px-2 py-0.5 text-xs">{{ $role->name }}</span>
                            @empty
                                <span class="text-gray-400 text-xs">Sin roles</span>
                            @endforelse
                        </div>
                    </td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $user->active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                            {{ $user->active ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">
                        <a href="{{ route('administration.users.show', $user) }}" class="text-blue-600 hover:underline">Ver</a>
                        @can('update', $user)
                            <a href="{{ route('administration.users.edit', $user) }}" class="ml-2 text-amber-600 hover:underline">Editar</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron usuarios.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $users->links() }}</div>
@endsection
