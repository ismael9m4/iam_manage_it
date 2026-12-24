@extends('layouts.app')
@section('title', 'Ticket '.$ticket->number.' - '.config('app.name'))
@section('header-title', 'Ticket '.$ticket->number)
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">{{ $ticket->subject }}</h2>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $ticket->number }} · Creado {{ $ticket->created_at?->format('d/m/Y H:i') }}
                        · Origen {{ $ticket->source }}
                    </p>
                </div>
                <span class="rounded px-3 py-1 text-xs bg-blue-100 text-blue-700">{{ $ticket->status?->label() }}</span>
            </div>
            <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div><dt class="text-gray-500">Cliente</dt><dd class="font-medium">{{ $ticket->client?->displayName() ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Prioridad</dt><dd>{{ $ticket->priority?->label() }}</dd></div>
                <div><dt class="text-gray-500">Equipo</dt><dd>{{ $ticket->equipment?->internal_code ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Sede</dt><dd>{{ $ticket->site?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Responsable</dt><dd>{{ $ticket->currentAssignment?->user?->name ?? 'Sin asignar' }}</dd></div>
                <div><dt class="text-gray-500">Mantenimiento</dt>
                    <dd>
                        @if ($ticket->service)
                            @can('view', $ticket->service)
                                <a href="{{ route('services.show', $ticket->service) }}" class="text-blue-600 hover:underline">{{ $ticket->service->number }}</a>
                            @else
                                {{ $ticket->service->number }}
                            @endcan
                        @elseif (! $ticket->status->isTerminal() && auth()->user()->can('update', $ticket) && auth()->user()->can('create', \App\Models\Service::class))
                            <form method="POST" action="{{ route('tickets.service.store', $ticket) }}" class="flex items-center gap-1">
                                @csrf
                                <select name="service_type" class="rounded border border-gray-300 px-2 py-1 text-xs">
                                    <option value="corrective">Correctivo</option>
                                    <option value="preventive">Preventivo</option>
                                </select>
                                <button class="rounded bg-gray-800 px-2 py-1 text-xs text-white">Crear orden</button>
                            </form>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div><dt class="text-gray-500">Vencimiento</dt><dd>{{ $ticket->due_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">SLA</dt><dd>{{ $ticket->sla_due_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-500">Descripción</dt><dd class="whitespace-pre-line">{{ $ticket->description ?: '—' }}</dd></div>
            </dl>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-3">Comentarios</h3>
            @if ($comments->isEmpty())
                <p class="text-sm text-gray-500">Sin comentarios.</p>
            @else
                <ul class="space-y-3">
                    @foreach ($comments as $comment)
                        <li class="border-b border-gray-100 pb-3 last:border-0">
                            <p class="text-sm whitespace-pre-line">{{ $comment->body }}</p>
                            <p class="text-xs text-gray-500 mt-1">
                                {{ $comment->user?->name ?? 'Sistema' }} · {{ $comment->created_at?->format('d/m/Y H:i') }}
                                @if ($comment->is_internal) <span class="ml-2 rounded bg-yellow-100 px-2 py-0.5">Interno</span> @endif
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
            @can('comment', $ticket)
                <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" class="mt-4 space-y-2">
                    @csrf
                    <textarea name="body" rows="3" required placeholder="Nuevo comentario" class="w-full rounded border border-gray-300 px-3 py-2 text-sm"></textarea>
                    @unless (auth()->user()->isTechnician())
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" name="is_internal" value="1" class="rounded"> Comentario interno
                        </label>
                    @endunless
                    <button class="block rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Agregar</button>
                </form>
            @endcan
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-3">Historial (solo lectura)</h3>
            <ol class="border-l border-gray-200 ml-2 space-y-3">
                @foreach ($ticket->events as $event)
                    <li class="ml-4 text-sm">
                        <p class="font-medium">{{ $event->event_type }}
                            @if ($event->from_value || $event->to_value)
                                <span class="text-gray-500">{{ $event->from_value }} → {{ $event->to_value }}</span>
                            @endif
                        </p>
                        <p class="text-xs text-gray-500">{{ $event->created_at?->format('d/m/Y H:i') }} · {{ $event->user?->name ?? 'Sistema' }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>

    <div class="space-y-6">
        @can('update', $ticket)
            <a href="{{ route('tickets.edit', $ticket) }}" class="block text-center rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Editar ticket</a>
        @endcan

        @can('assign', $ticket)
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold mb-3">Responsable</h3>
                <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="space-y-2">
                    @csrf
                    <select name="user_id" required class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                        <option value="">— Seleccionar —</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <input name="reason" placeholder="Motivo (opcional)" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Asignar / reasignar</button>
                </form>
            </div>
        @endcan

        @if (! $ticket->status->isTerminal())
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold mb-3">Cambiar estado</h3>
                <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="space-y-2">
                    @csrf
                    @method('PATCH')
                    <select name="status" required class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                        @foreach ($ticket->status->allowedTransitions() as $transition)
                            @can(\App\Enums\TicketStatus::actionFor($ticket->status, $transition))
                                <option value="{{ $transition->value }}">{{ $transition->label() }}</option>
                            @endcan
                        @endforeach
                    </select>
                    <input name="note" placeholder="Nota (opcional)" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <button class="rounded bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">Aplicar</button>
                </form>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-3">Historial de responsables</h3>
            <ul class="space-y-2 text-sm">
                @foreach ($ticket->assignments as $assignment)
                    <li>
                        <span class="font-medium">{{ $assignment->user?->name }}</span>
                        <span class="text-xs text-gray-500">{{ $assignment->assigned_at?->format('d/m/Y H:i') }}
                            @if ($assignment->unassigned_at) · hasta {{ $assignment->unassigned_at->format('d/m/Y H:i') }} @else · vigente @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
