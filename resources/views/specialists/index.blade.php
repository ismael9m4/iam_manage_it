@extends('layouts.app')
@section('title', 'Técnicos - '.config('app.name'))
@section('header-title', 'Técnicos')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ route('specialists.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Nombre, DNI, email..."
               class="rounded border border-gray-300 px-3 py-2 text-sm w-full sm:w-64">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\Specialist::class)
        <a href="{{ route('specialists.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo técnico</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Nombre</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">DNI</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Tipo profesional</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Especialidad</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Movilidad</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Email</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Usuario</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($specialists as $specialist)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('specialists.show', $specialist) }}" class="hover:text-blue-600">{{ $specialist->displayName() }}</a>
                    </td>
                    <td class="px-4 py-2 text-gray-700">{{ $specialist->dni ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $specialist->professional_type?->label() ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $specialist->specialty ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $specialist->has_mobility ? 'Sí' : 'No' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $specialist->email ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $specialist->user?->name ?? '—' }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $specialist->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $specialist->status }}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">
                        <a href="{{ route('specialists.show', $specialist) }}" class="text-blue-600 hover:underline">Ver</a>
                        @can('update', $specialist)
                            <a href="{{ route('specialists.edit', $specialist) }}" class="ml-2 text-amber-600 hover:underline">Editar</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">No se encontraron técnicos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $specialists->links() }}</div>
@endsection
