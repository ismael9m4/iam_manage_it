@extends('layouts.app')
@section('title', 'Cambio '.$change->number.' - '.config('app.name'))
@section('header-title', 'Cambio '.$change->number)
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-lg shadow p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold">{{ $change->title }}</h2>
                <p class="text-xs text-gray-500 mt-1">{{ $change->number }} · {{ $change->created_at?->format('d/m/Y H:i') }}</p>
            </div>
            <div class="flex gap-2">
                <span class="rounded px-2 py-1 text-xs bg-gray-100 text-gray-700">{{ $change->risk?->label() }}</span>
                <span class="rounded px-2 py-1 text-xs bg-blue-100 text-blue-700">{{ $change->status?->label() }}</span>
            </div>
        </div>
        <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="text-gray-500">Cliente</dt><dd>{{ $change->client?->displayName() ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Sede</dt><dd>{{ $change->site?->name ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Equipo</dt><dd>{{ $change->equipment?->internal_code ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Ticket</dt><dd>{{ $change->ticket?->number ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Solicitud</dt><dd>{{ $change->request?->number ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Solicitante</dt><dd>{{ $change->requester?->name ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Aprobado por</dt><dd>{{ $change->approver?->name ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Implementado</dt><dd>{{ $change->implemented_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-gray-500">Descripción</dt><dd class="whitespace-pre-line">{{ $change->description ?: '—' }}</dd></div>
            @if ($change->rejection_reason)
                <div class="sm:col-span-2"><dt class="text-gray-500">Motivo de rechazo</dt><dd>{{ $change->rejection_reason }}</dd></div>
            @endif
        </dl>
    </div>
    <div class="space-y-6">
        @if (! $change->status->isTerminal())
            @can('approve', $change)
                @if ($change->risk !== \App\Enums\ChangeRisk::High || auth()->user()->hasAnyRole(['admin', 'super_admin']))
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="font-semibold mb-3">Decisión</h3>
                    <form method="POST" action="{{ route('changes.decide', $change) }}" class="space-y-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                            <option value="approved">Aprobar</option>
                            @can('reject', $change)<option value="rejected">Rechazar</option>@endcan
                        </select>
                        <input name="reason" placeholder="Motivo (obligatorio al rechazar)" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                        <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Guardar decisión</button>
                    </form>
                    @if ($change->risk === \App\Enums\ChangeRisk::High)
                        <p class="mt-2 text-xs text-red-600">Cambio de riesgo alto: sólo admin/super_admin puede aprobarlo.</p>
                    @endif
                </div>
                @endif
            @endcan
            @if ($change->status === \App\Enums\ChangeStatus::Approved)
            @can('implement', $change)
                <form method="POST" action="{{ route('changes.implement', $change) }}">
                    @csrf
                    <button class="w-full rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">Marcar implementado</button>
                </form>
            @endcan
            @endif
        @endif
    </div>
</div>
@endsection
