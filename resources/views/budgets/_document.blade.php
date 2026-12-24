{{--
    Documento de presupuesto (POST-F9 BUDGET #1): estructura exigida
    PRESUPUESTO | organización activa | ID · Cliente · Fecha · Vencimiento · Condiciones de pago
    + tabla N° · Descripción · Cantidad · Precio · Total + TOTAL general.

    Compartido por la vista web (budgets/document) y el PDF (budgets/pdf) para que
    ambos muestren EXACTAMENTE la misma información.

    Nota de impresión: se usan <table> reales (no display:table sobre dl/div) porque
    Dompdf sólo pagina de forma fiable con tablas nativas, y el TOTAL va fuera del
    <tfoot> — Dompdf falla con "Parent table not found" al partir una tabla con
    tfoot entre páginas.
--}}
@php
    $organization = $organization ?? \App\Support\Branding::organization();
    $currency = $budget->currency ?? '';
    $money = fn ($value) => number_format((float) $value, 2, ',', '.');
    $date = fn ($value) => $value?->format('d/m/Y') ?? '—';
@endphp

{{-- ============================ CABECERA ============================ --}}
<div class="doc-header">
    {{-- Título centrado con jerarquía de documento --}}
    <div class="doc-header-title">
        <h1 class="doc-title">PRESUPUESTO</h1>
        <p class="doc-number">{{ $budget->number }}</p>
    </div>

    {{-- Organización activa: esquina superior derecha (mecanismo Support\Branding) --}}
    <div class="doc-header-org">
        <span class="doc-org-label">Organización</span>
        <span class="doc-org-name">{{ $organization?->name ?? config('app.name') }}</span>
        @if ($organization?->trade_name || $organization?->tax_id)
            <span class="doc-org-meta">
                {{ collect([$organization->trade_name, $organization->tax_id ? 'CUIT '.$organization->tax_id : null])->filter()->implode(' · ') }}
            </span>
        @endif
    </div>
</div>

{{-- ============================ DATOS ============================ --}}
<table class="doc-meta">
    <tr>
        <th>ID</th>
        <td>{{ $budget->number }}</td>
    </tr>
    <tr>
        <th>Cliente</th>
        <td>{{ $budget->clientLabel() }}</td>
    </tr>
    <tr>
        <th>Fecha</th>
        <td>{{ $date($budget->issue_date) }}</td>
    </tr>
    <tr>
        <th>Vencimiento</th>
        <td>{{ $date($budget->valid_until) }}</td>
    </tr>
    <tr>
        <th>Condiciones de pago</th>
        <td>{{ $budget->payment_terms ?: '—' }}</td>
    </tr>
</table>

{{-- ============================ ITEMS ============================ --}}
{{-- Conceptos EXACTOS: N° · Descripción · Cantidad · Precio · Total (POST-F9 A.5).
     El concepto visible de una línea es el Ítem genérico. La asociación técnica
     heredada (equipment_id) se conserva en la base para trazabilidad, pero NO se
     imprime ni se muestra como concepto del presupuesto. --}}
<table class="doc-table">
    <thead>
        <tr>
            <th class="col-n">N°</th>
            <th class="col-desc">Descripción</th>
            <th class="col-qty">Cantidad</th>
            <th class="col-price">Precio</th>
            <th class="col-total">Total</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($budget->items as $index => $item)
            <tr>
                <td class="col-n">{{ $index + 1 }}</td>
                <td class="col-desc">
                    <span class="item-description">{{ $item->description }}</span>
                    @if ($item->currency && $item->currency !== $budget->currency)
                        <span class="item-note">{{ $item->currency }}</span>
                    @endif
                </td>
                <td class="col-qty">{{ $item->quantity }}</td>
                <td class="col-price">{{ $money($item->unit_price) }}</td>
                <td class="col-total">{{ $money($item->line_total) }}</td>
            </tr>
        @empty
            <tr>
                <td class="col-n">—</td>
                <td class="col-desc">Sin ítems.</td>
                <td class="col-qty">—</td>
                <td class="col-price">—</td>
                <td class="col-total">—</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{-- ============================ TOTAL ============================ --}}
{{-- El TOTAL general va en su propia tabla: el desglose no es un concepto de línea
     y así el documento imprime igual aunque la tabla de ítems se parta en páginas. --}}
<table class="doc-totals">
    <tr>
        <td class="doc-totals-label">Subtotal</td>
        <td class="doc-totals-value">{{ $money($budget->subtotal) }}</td>
    </tr>
    @if ((float) $budget->discount_total > 0)
        <tr>
            <td class="doc-totals-label">Descuento</td>
            <td class="doc-totals-value">-{{ $money($budget->discount_total) }}</td>
        </tr>
    @endif
    @if ($budget->tax_rate !== null)
        <tr>
            <td class="doc-totals-label">IVA ({{ rtrim(rtrim((string) $budget->tax_rate, '0'), '.') }}%)</td>
            <td class="doc-totals-value">{{ $money($budget->tax_amount) }}</td>
        </tr>
    @endif
    <tr class="doc-totals-grand">
        <td class="doc-totals-label">TOTAL</td>
        <td class="doc-totals-value">{{ $money($budget->total) }} {{ $currency }}</td>
    </tr>
</table>

@if ($budget->notes)
    <div class="doc-notes">
        <strong>Notas:</strong> {{ $budget->notes }}
    </div>
@endif
