{{--
    Documento del presupuesto en la vista web (POST-F9 BUDGET #1).

    Comparte marcado y estilos con el PDF (`budgets._document` +
    `budgets._document_styles`): la información visible y la impresa son idénticas
    (PRESUPUESTO, organización activa, ID, cliente, fecha, vencimiento, condiciones
    de pago, tabla N°/Descripción/Cantidad/Precio/Total y TOTAL general).

    Esta vista sólo aporta el cromo de la aplicación: acciones, estado, historial y
    transiciones disponibles (todo oculto al imprimir).
--}}
@php $generatedAt = now(); @endphp

<div class="mx-auto w-full max-w-4xl">
    @include('budgets._document_styles')

    {{-- ============================ ESTADO (informativo) ============================ --}}
    <div class="mb-4 flex flex-wrap items-center justify-center gap-2 print:hidden">
        <span class="rounded px-3 py-1 text-sm {{ $budget->status->isTerminal() ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
            {{ $budget->status->label() }}
        </span>
        @if ($budget->equipment || $budget->service || $budget->convertedService)
            {{-- Referencias internas de trazabilidad (fuera del documento, ocultas al
                 imprimir). La línea del presupuesto sigue siendo un Ítem genérico. --}}
            <span class="text-xs text-gray-500">
                @if ($budget->equipment)Referencia técnica: {{ $budget->equipment->internal_code }}@endif
                @if ($budget->service) · Servicio: {{ $budget->service->number }}@endif
                @if ($budget->convertedService) · Convertido en {{ $budget->convertedService->number }}@endif
            </span>
        @endif
    </div>

    {{-- ============================ DOCUMENTO ============================ --}}
    <div class="overflow-x-auto rounded-lg bg-white p-6 shadow print:overflow-visible print:rounded-none print:p-0 print:shadow-none">
        <div class="min-w-[30rem]">
            @include('budgets._document', ['organization' => $organization])
        </div>
    </div>

    {{-- ============================ HISTORIAL ============================ --}}
    <div class="mt-4 rounded-lg bg-white p-6 shadow print:hidden">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Historial de estados</h2>
        <ul class="space-y-2 text-sm">
            @forelse ($budget->statusHistory as $event)
                <li class="flex flex-wrap items-center gap-2">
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

    {{-- ============================ TRANSICIONES ============================ --}}
    <div class="mt-4 grid grid-cols-1 gap-4 print:hidden sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($budget->status->allowedTransitions() as $target)
            @if ($target->value === \App\Enums\BudgetStatus::Sent->value && $budget->isDraft())
                @can('send', $budget)
                    <div class="rounded-lg bg-white p-4 shadow">
                        <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Enviar</h3>
                        <p class="mb-3 text-xs text-gray-500">Congela ítems y valores (#29).</p>
                        <form method="POST" action="{{ route('budgets.send', ['budget' => $budget]) }}">
                            @csrf
                            <button class="w-full rounded bg-green-600 px-3 py-2 text-sm text-white hover:bg-green-700">Enviar presupuesto</button>
                        </form>
                    </div>
                @endcan
            @elseif ($target->value === \App\Enums\BudgetStatus::Approved->value)
                @can('approve', $budget)
                    <div class="rounded-lg bg-white p-4 shadow">
                        <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Aprobar</h3>
                        <form method="POST" action="{{ route('budgets.approve', ['budget' => $budget]) }}">
                            @csrf
                            <button class="w-full rounded bg-green-600 px-3 py-2 text-sm text-white hover:bg-green-700">Aprobar presupuesto</button>
                        </form>
                    </div>
                @endcan
            @elseif ($target->value === \App\Enums\BudgetStatus::Rejected->value)
                @can('reject', $budget)
                    <div class="rounded-lg bg-white p-4 shadow">
                        <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Rechazar</h3>
                        <form method="POST" action="{{ route('budgets.reject', ['budget' => $budget]) }}" class="space-y-2">
                            @csrf
                            <textarea name="reason" placeholder="Motivo (opcional)" rows="2" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm"></textarea>
                            <button class="w-full rounded bg-red-600 px-3 py-2 text-sm text-white hover:bg-red-700">Rechazar presupuesto</button>
                        </form>
                    </div>
                @endcan
            @elseif ($target->value === \App\Enums\BudgetStatus::Converted->value)
                @can('convert', $budget)
                    <div class="rounded-lg bg-white p-4 shadow">
                        <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Convertir</h3>
                        <p class="mb-3 text-xs text-gray-500">Crea el servicio OS- (#29).</p>
                        <form method="POST" action="{{ route('budgets.convert', ['budget' => $budget]) }}">
                            @csrf
                            <button class="w-full rounded bg-blue-600 px-3 py-2 text-sm text-white hover:bg-blue-700">Crear servicio OS-</button>
                        </form>
                    </div>
                @endcan
            @endif
        @endforeach
    </div>
</div>
