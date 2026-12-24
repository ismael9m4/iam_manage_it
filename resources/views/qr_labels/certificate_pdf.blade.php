<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1a1a1a; }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { font-size: 18px; margin: 0 0 4px; color: #0f172a; }
        .header .org { font-size: 13px; color: #475569; }
        .header .meta { font-size: 10px; color: #64748b; margin-top: 6px; }
        .counts { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .counts th, .counts td { border: 1px solid #e2e8f0; padding: 8px; text-align: left; }
        .counts th { background: #f1f5f9; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th, table.items td { border: 1px solid #e2e8f0; padding: 6px 8px; text-align: left; }
        table.items th { background: #f1f5f9; }
        .footer { margin-top: 28px; padding-top: 12px; border-top: 1px solid #cbd5e1; font-size: 10px; color: #64748b; }
        .badges { margin: 4px 0; }
        .badge { display: inline-block; border-radius: 10px; padding: 2px 8px; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Certificado de Relevamiento de Instalación</h1>
        <div class="org">{{ $branding?->trade_name ?? config('app.name') }}</div>
        <div class="meta">
            Emitido el {{ $generatedAt->format('d/m/Y H:i') }} ·
            Alcance: {{ $scope === 'equipment' ? 'Equipo individual' : ($scope === 'collection' ? 'Colección (tipo)' : ($scope === 'client' ? 'Cliente' : 'Todas las unidades')) }}
            @if ($type) — {{ $type->name }} @endif
            @if ($client) — {{ $client->displayName() }} @endif
        </div>
    </div>

    <h2 style="font-size:13px;">Resumen</h2>
    <table class="counts">
        <tr>
            <th>Equipos activos</th>
            <th>Con problemas / en proceso</th>
            <th>Dados de baja</th>
            <th>Total relevados</th>
        </tr>
        <tr>
            <td>{{ $counts['activos'] }}</td>
            <td>{{ $counts['con_problemas'] }}</td>
            <td>{{ $counts['dados_de_baja'] }}</td>
            <td>{{ $counts['total_relevados'] }}</td>
        </tr>
    </table>

    <h2 style="font-size:13px;">Detalle conciliado</h2>
    <table class="items">
        <thead>
            <tr>
                <th>Código</th>
                <th>Tipo</th>
                <th>Marca / Modelo</th>
                <th>Estado</th>
                <th>Condición</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($equipment as $item)
                <tr>
                    <td>{{ $item->internal_code }}</td>
                    <td>{{ $item->equipmentType?->name }}</td>
                    <td>{{ trim(($item->brand ?? '').' '.($item->model ?? '')) ?: '—' }}</td>
                    <td>{{ $item->status?->label() ?? $item->status }}</td>
                    <td>{{ $item->condition?->label() ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Sin equipos en el alcance seleccionado.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Documento generado automáticamente por el sistema. Este certificado describe el estado
        registrado de los equipos a la fecha de emisión y no constituye un informe técnico de valor.
    </div>
</body>
</html>
