<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Equipo registrado — {{ $branding['organization'] }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white rounded-lg shadow p-8 max-w-md w-full">
        <h1 class="text-xl font-semibold text-gray-900">Identificación de equipo</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $branding['organization'] }}</p>

        <dl class="mt-6 space-y-3 text-sm">
            @forelse ($projection as $label => $value)
                @if ($value !== null && $value !== '')
                    <div class="flex justify-between gap-4 border-b border-gray-100 pb-2">
                        <dt class="text-gray-500">{{ $label }}</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $value }}</dd>
                    </div>
                @endif
            @empty
                <p class="text-gray-400">Sin información pública disponible.</p>
            @endforelse
        </dl>

        @if ($branding['contact'])
            <div class="mt-6 bg-blue-50 rounded p-3 text-sm text-blue-800">
                {{ $branding['contact'] }}
            </div>
        @endif

        @if ($canView && $equipment)
            <div class="mt-6">
                <a href="{{ route('equipment.show', $equipment) }}"
                   class="inline-block w-full text-center rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                    Ver ficha técnica completa
                </a>
            </div>
        @endif

        <p class="mt-6 text-xs text-gray-400 text-center">Verificación no autenticada · Este QR solo identifica el equipo.</p>
    </div>
</body>
</html>