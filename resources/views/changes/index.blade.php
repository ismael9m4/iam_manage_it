@extends('layouts.app')
@section('title', 'Cambios - '.config('app.name'))
@section('header-title', 'Cambios')
@section('content')
<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <form method="GET" action="{{ route('changes.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Estado —</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="risk" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Riesgo —</option>
            @foreach (\App\Enums\ChangeRisk::cases() as $risk)
                <option value="{{ $risk->value }}" @selected(request('risk') === $risk->value)>{{ $risk->label() }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
    @can('create', \App\Models\ChangeRequest::class)
        <a href="{{ route('changes.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo cambio</a>
    @endcan
</div>
<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Número</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Título</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Riesgo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Equipo / sede</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Solicitante</th>
                <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600">Estado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($changes as $change)
                <tr>
                    <td class="px-4 py-2 font-medium">
                        <a href="{{ route('changes.show', $change) }}" class="text-blue-600 hover:underline">{{ $change->number }}</a>
                    </td>
                    <td class="px-4 py-2">{{ $change->title }}</td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $change->risk === \App\Enums\ChangeRisk::High ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700' }}">
                            {{ $change->risk?->label() }}
                        </span>
                    </td>
                    <td class="px-4 py-2">{{ $change->equipment?->internal_code ?? $change->site?->name ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $change->requester?->name ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $change->status?->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron cambios.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $changes->links() }}</div>
@endsection
