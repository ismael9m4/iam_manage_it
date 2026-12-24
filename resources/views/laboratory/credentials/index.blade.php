@extends('layouts.app')
@section('title', 'Credenciales - Laboratorio - '.config('app.name'))
@section('header-title', 'Credenciales de laboratorio')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <p class="text-sm text-gray-600">Credenciales por equipo, cifradas en reposo (SECURITY.md).</p>
    @can('create', \App\Models\LaboratoryCredential::class)
        <a href="{{ route('laboratory.credentials.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nueva credencial</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Equipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Etiqueta</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($credentials as $credential)
                <tr>
                    <td class="px-4 py-2 text-gray-700">
                        {{ $credential->equipment?->internal_code }} — {{ $credential->equipment?->brand }} {{ $credential->equipment?->model }}
                    </td>
                    <td class="px-4 py-2 text-gray-900">{{ $credential->label }}</td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">
                        <a href="{{ route('laboratory.credentials.show', $credential) }}" class="text-blue-600 hover:underline">Ver</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 py-8 text-center text-gray-500">No hay credenciales registradas.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $credentials->links() }}</div>
@endsection
