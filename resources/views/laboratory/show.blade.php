@extends('layouts.app')
@section('title', $entry->number.' - Laboratorio - '.config('app.name'))
@section('header-title', 'Ingreso '.$entry->number)
@section('content')
<div class="mb-4 flex flex-wrap items-center gap-2">
    <a href="{{ route('laboratory.index') }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
    @can('update', $entry)
        <a href="{{ route('laboratory.edit', $entry) }}" class="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">Editar</a>
    @endcan
    <span class="ml-auto self-center rounded px-3 py-1 text-sm {{ $entry->status->isTerminal() ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
        {{ $entry->status->label() }}
    </span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white rounded-lg shadow p-6 space-y-3">
            <h3 class="text-lg font-semibold text-gray-800">Detalle</h3>
            <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                <div><span class="text-gray-500">Cliente:</span> {{ $entry->client?->displayName() }}</div>
                <div><span class="text-gray-500">Ingreso:</span> {{ $entry->entry_datetime?->format('d/m/Y H:i') }}</div>
                <div><span class="text-gray-500">Recibido por:</span> {{ $entry->receivedBy?->name ?? '—' }}</div>
                <div><span class="text-gray-500">Egreso:</span> {{ $entry->exit_datetime?->format('d/m/Y H:i') ?? '—' }}</div>
                @if ($entry->exitTechnician)
                    <div><span class="text-gray-500">Técnico de egreso:</span> {{ $entry->exitTechnician->displayName() }}</div>
                @endif
                <div><span class="text-gray-500">Comprobante:</span> {{ $entry->receipt_printed_at?->format('d/m/Y H:i') ?? 'No impreso' }}</div>
            </div>
            @if ($entry->problem_report)
                <p class="text-sm text-gray-700"><span class="font-medium">Problema informado:</span> {{ $entry->problem_report }}</p>
            @endif
            @if ($entry->intake_notes)
                <p class="text-sm text-gray-700"><span class="font-medium">Notas de ingreso:</span> {{ $entry->intake_notes }}</p>
            @endif
            @if ($entry->diagnosis)
                <p class="text-sm text-gray-700"><span class="font-medium">Diagnóstico:</span> {{ $entry->diagnosis }}</p>
            @endif
            @if ($entry->work_performed)
                <p class="text-sm text-gray-700"><span class="font-medium">Trabajo realizado:</span> {{ $entry->work_performed }}</p>
            @endif
            @if ($entry->final_condition)
                <p class="text-sm text-gray-700"><span class="font-medium">Condición final:</span> {{ $entry->final_condition }}</p>
            @endif
            @if ($entry->exit_notes)
                <p class="text-sm text-gray-700"><span class="font-medium">Notas de egreso:</span> {{ $entry->exit_notes }}</p>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Equipos y accesorios</h3>
            @forelse ($entry->entryEquipment as $row)
                <div class="border border-gray-200 rounded p-4 mb-3">
                    <div class="text-sm font-medium">{{ $row->equipment->internal_code }} — {{ $row->equipment->brand }} {{ $row->equipment->model }}</div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm mt-2">
                        <div><span class="text-gray-500">Condición ingreso:</span> {{ $row->condition_in }}</div>
                        <div><span class="text-gray-500">Condición egreso:</span> {{ $row->condition_out ?? '—' }}</div>
                    </div>
                    @if ($row->observations)
                        <p class="text-sm text-gray-600 mt-1"><span class="text-gray-500">Observaciones:</span> {{ $row->observations }}</p>
                    @endif

                    @php($rowItems = $entry->items->where('laboratory_entry_equipment_id', $row->id))
                    @if ($rowItems->isNotEmpty())
                        {{-- Contenedor con scroll: la tabla no fuerza scroll horizontal de la página. --}}
                        <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase text-gray-500">
                                    <th class="py-1">Accesorio</th>
                                    <th>Cant.</th>
                                    <th>Devolución</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rowItems as $item)
                                    <tr>
                                        <td class="py-1">{{ $item->name }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td>{{ $item->returned_at?->format('d/m/Y H:i') ?? 'Pendiente' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    @else
                        <p class="text-xs text-gray-400 mt-2">Sin accesorios registrados.</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">Sin equipos asociados.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Historial de estados</h3>
            <ul class="space-y-2 text-sm">
                @forelse ($entry->statusHistory as $event)
                    <li class="flex items-center gap-2">
                        <span class="rounded bg-gray-100 px-2 py-0.5 text-xs">{{ $event->from_status }} &rarr; {{ $event->to_status }}</span>
                        @if ($event->reason)
                            <span class="text-gray-600">{{ $event->reason }}</span>
                        @endif
                        <span class="text-gray-500">{{ $event->created_at?->format('d/m/Y H:i') }} · {{ $event->user?->name ?? 'Sistema' }}</span>
                    </li>
                @empty
                    <li class="text-gray-500">Sin transiciones registradas.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="space-y-5">
        @can('update', $entry)
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Comprobante (#25)</h3>
                <form method="POST" action="{{ route('laboratory.receipt', ['entry' => $entry]) }}">
                    @csrf
                    <button class="w-full rounded bg-gray-700 px-3 py-1.5 text-sm text-white hover:bg-gray-800">Marcar impreso</button>
                </form>
            </div>
        @endcan

        @can('update', $entry)
@foreach ($entry->status->allowedTransitions() as $target)
            @if ($target->value === \App\Enums\LaboratoryEntryStatus::Closed->value)
                @can('closeEgress', $entry)
                    @include('laboratory.partials.egress-form')
                @endcan
            @elseif ($target->value === \App\Enums\LaboratoryEntryStatus::Cancelled->value)
                @can('cancel', $entry)
                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Cancelar ingreso</h3>
                        <form method="POST" action="{{ route('laboratory.cancel', ['entry' => $entry]) }}" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <textarea name="reason" required placeholder="Motivo de cancelación *" rows="2" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm"></textarea>
                            <button class="w-full rounded bg-red-600 px-3 py-1.5 text-sm text-white hover:bg-red-700">Cancelar ingreso</button>
                        </form>
                    </div>
                @endcan
            @else
                @can('update', $entry)
                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Avance</h3>
                        <form method="POST" action="{{ route('laboratory.status', ['entry' => $entry]) }}" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $target->value }}">
                            <button class="w-full rounded bg-green-600 px-3 py-1.5 text-sm text-white hover:bg-green-700">Pasar a {{ $target->label() }}</button>
                        </form>
                    </div>
                @endcan
            @endif
        @endforeach
        @endcan
    </div>
</div>
@endsection
