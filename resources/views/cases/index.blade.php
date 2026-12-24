@extends('layouts.app')
@section('title', 'Casos - '.config('app.name'))
@section('header-title', 'Casos')
@section('content')
<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <form method="GET" action="{{ route('cases.index') }}" class="flex items-center gap-2">
        <input name="status" value="{{ request('status') }}" placeholder="Estado (open/closed)" class="rounded border border-gray-300 px-3 py-2 text-sm">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\TechnicalCase::class)
        <a href="{{ route('cases.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo caso</a>
    @endcan
</div>
<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Número</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Título</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Cliente</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Estado</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Apertura</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($cases as $case)
                <tr>
                    <td class="px-4 py-2 font-medium">
                        <a href="{{ route('cases.show', $case) }}" class="text-blue-600 hover:underline">{{ $case->number }}</a>
                    </td>
                    <td class="px-4 py-2">{{ $case->title }}</td>
                    <td class="px-4 py-2">{{ $case->client?->displayName() }}</td>
                    <td class="px-4 py-2">{{ $case->status }}</td>
                    <td class="px-4 py-2">{{ $case->opened_at?->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No se encontraron casos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $cases->links() }}</div>
@endsection
