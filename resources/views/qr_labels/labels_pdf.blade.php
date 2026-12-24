<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { font-size: 14px; margin-bottom: 4px; }
        .meta { color: #555; margin-bottom: 16px; font-size: 9px; }
        .label-card { border: 1px solid #ccc; border-radius: 6px; padding: 10px;
                      margin-bottom: 10px; page-break-inside: avoid; }
        .label-card .head { font-weight: bold; font-size: 11px; }
        .label-card .fields { margin-top: 4px; color: #333; }
        .label-card svg { width: 96px; height: 96px; display: block; margin-top: 6px; }
    </style>
</head>
<body>
    <h1>Etiqueta — {{ $generation->kindLabel() }}</h1>
    <p class="meta">N° reg. {{ $generation->id }} · {{ $generation->created_at->format('d/m/Y H:i') }}
        · Tamaño {{ $generation->size_preset }} ×{{ $generation->copies }}</p>

    @forelse ($items as $item)
        @php $e = $item->equipment; @endphp
        @if ($e)
            <div class="label-card">
                <div class="head">{{ $e->internal_code }}</div>
                <div class="fields">
                    {{ $e->equipmentType?->name }} — {{ trim(($e->brand ?? '').' '.($e->model ?? '')) ?: 'Sin marca/modelo' }}<br>
                    N° serie: {{ $e->serial_number ?? '—' }}
                </div>
                @if ($e->qrIdentity)
                    {!! app(\App\Services\QrGraphicService::class)->svg($e->qrIdentity, 180) !!}
                @endif
            </div>
        @endif
    @empty
        <p>Sin equipos.</p>
    @endforelse
</body>
</html>