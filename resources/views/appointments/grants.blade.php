@extends('layouts.app')
@section('title', 'Delegaciones de agenda - '.config('app.name'))
@section('header-title', 'Delegaciones de agenda')
@section('content')
<a href="{{ route('appointments.index') }}" class="text-sm text-blue-600 hover:underline">← Volver a la agenda</a>

<div class="mt-4 grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 bg-white rounded-lg shadow overflow-x-auto">
        <div class="px-4 py-3 border-b border-gray-200">
            <h2 class="text-sm font-semibold text-gray-800">Otorgadas y recibidas</h2>
            <p class="text-xs text-gray-500">Sin una delegación explícita, ningún usuario ve agenda ajena (F9-E).</p>
        </div>
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Dueño de agenda</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Delegado</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Otorgó</th>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($grants as $grant)
                    <tr>
                        <td class="px-4 py-2 text-gray-900">{{ $grant->grantor?->name ?? '—' }}</td>
                        <td class="px-4 py-2 text-gray-700">{{ $grant->grantee?->name ?? '—' }}</td>
                        <td class="px-4 py-2 text-gray-700">{{ $grant->creator?->name ?? '—' }}</td>
                        <td class="px-4 py-2">
                            <form method="POST" action="{{ route('appointments.grants.destroy', $grant) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-600 hover:underline" title="Revocar delegación">Revocar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">No hay delegaciones registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-lg shadow p-5">
        <h2 class="text-sm font-semibold text-gray-800">Nueva delegación</h2>
        <form method="POST" action="{{ route('appointments.grants.store') }}" class="mt-3 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700">Dueño de la agenda</label>
                <select name="grantor_user_id" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">Seleccione...</option>
                    @foreach ($grantors as $user)
                        <option value="{{ $user->id }}" @selected(old('grantor_user_id') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">Usuarios vinculados a un técnico/personal.</p>
                @error('grantor_user_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Usuario delegado</label>
                <select name="grantee_user_id" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">Seleccione...</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('grantee_user_id') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
                @error('grantee_user_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <button class="w-full rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Otorgar delegación</button>
        </form>
    </div>
</div>
@endsection
