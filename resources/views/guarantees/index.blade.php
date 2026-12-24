@extends('layouts.app')
@section('title', 'Garantías - '.config('app.name'))
@section('header-title', 'Garantías')
@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <p class="text-sm text-gray-600">Garantías de servicios. Vencida / próxima a vencer son derivadas de fecha.</p>
    <form method="GET" action="{{ route('guarantees.index') }}" class="flex items-center gap-2">
        <select name="status" class="rounded border border-gray-300 px-3 py-2 text-sm">
            <option value="">— Estado —</option>
            @foreach (['active' => 'Vigente', 'annulled' => 'Anulada'] as $v => $l)
                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
            @endforeach
        </select>
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filtrar</button>
    </form>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Código</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Servicio</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Equipo</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Vigencia</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($guarantees as $guarantee)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">
                        <a href="{{ route('guarantees.show', $guarantee) }}" class="hover:text-blue-600">{{ $guarantee->ulid }}</a>
                    </td>
                    <td class="px-4 py-2 text-gray-700">{{ $guarantee->service?->number ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">{{ $guarantee->equipment?->internal_code ?? '—' }}</td>
                    <td class="px-4 py-2 text-gray-700">
                        {{ $guarantee->start_date->format('d/m/Y') }} → {{ $guarantee->end_date->format('d/m/Y') }}
                    </td>
                    <td class="px-4 py-2">
                        <span class="rounded px-2 py-0.5 text-xs {{ $guarantee->status === 'annulled' ? 'bg-gray-100 text-gray-500' : ($guarantee->isExpired() ? 'bg-red-100 text-red-700' : ($guarantee->isExpiring() ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700')) }}">
                            {{ $guarantee->stateLabel() }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Sin garantías.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="px-4 py-3 border-t border-gray-100">{{ $guarantees->links() }}</div>
</div>
@endsection
