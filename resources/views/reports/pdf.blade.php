<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} · {{ $branding?->trade_name ?? config('app.name') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #1f2937; padding-bottom: 8px; margin-bottom: 12px; }
        .org-name { font-size: 14px; font-weight: bold; }
        .report-title { font-size: 13px; font-weight: bold; margin-top: 4px; text-transform: capitalize; }
        .meta { color: #6b7280; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f3f4f6; text-align: left; padding: 5px 6px; border: 1px solid #d1d5db; font-size: 9px; text-transform: uppercase; }
        td { padding: 4px 6px; border: 1px solid #e5e7eb; }
        tbody tr:nth-child(even) { background: #f9fafb; }
        .footer { margin-top: 14px; color: #9ca3af; font-size: 8px; }
        .filters { margin-bottom: 10px; font-size: 9px; color: #374151; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="org-name">{{ $branding?->trade_name ?? config('app.name') }}</div>
            <div class="report-title">{{ $title }}</div>
            <div class="meta">Generado: {{ $generatedAt->format('d/m/Y H:i') }}</div>
        </div>
        <div class="meta">
            @if ($branding)
                {{ $branding->legal_name ?? '' }}<br>
                {{ $branding->tax_id ?? '' }}
            @endif
        </div>
    </div>

    @if ($filters)
        <div class="filters">
            <strong>Filtros:</strong>
            @php
                $parts = [];
                foreach ($filters as $k => $v) {
                    if ($v === null || $v === '' || $v === 'all') {
                        continue;
                    }
                    $value = $v instanceof \Carbon\CarbonInterface ? $v->format('d/m/Y') : (string) $v;
                    $parts[] = ucfirst(str_replace('_', ' ', $k)).': '.$value;
                }
            @endphp
            {{ $parts ? implode(' · ', $parts) : 'Todos' }}
        </div>
    @endif

    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}" style="text-align:center;padding:10px;">Sin resultados</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        {{ $branding?->qr_public_contact ?? config('app.name') }} · Documento generado por IAM Manage IT
    </div>
</body>
</html>
