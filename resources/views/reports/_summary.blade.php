@php
    $summary = $report['summary'] ?? [];
    $chips = [];
    if (isset($summary['total'])) {
        $chips[] = ['label' => 'Filas', 'value' => $summary['total']];
    }
    if (isset($summary['abiertos'])) {
        $chips[] = ['label' => 'Abiertos', 'value' => $summary['abiertos']];
    }
    if (isset($summary['cobrado'])) {
        $chips[] = ['label' => 'Cobrado', 'value' => '$ '.number_format((float) $summary['cobrado'], 2)];
    }
    if (isset($summary['cargado'])) {
        $chips[] = ['label' => 'Cargado', 'value' => '$ '.number_format((float) $summary['cargado'], 2)];
    }
    if (isset($summary['importe'])) {
        $chips[] = ['label' => 'Importe total', 'value' => '$ '.number_format((float) $summary['importe'], 2)];
    }
@endphp

@if ($chips)
    <div class="flex flex-wrap gap-3 mb-4">
        @foreach ($chips as $chip)
            <div class="bg-gray-100 border rounded-lg px-4 py-2">
                <p class="text-xs text-gray-500">{{ $chip['label'] }}</p>
                <p class="text-lg font-bold text-gray-800">{{ $chip['value'] }}</p>
            </div>
        @endforeach
    </div>
@endif