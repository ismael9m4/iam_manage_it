@extends('layouts.app')
@section('title', 'Revelar credencial - Laboratorio - '.config('app.name'))
@section('header-title', 'Credencial revelada')
@section('content')
<div class="mb-4">
    <a href="{{ route('laboratory.credentials.show', $credential) }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
</div>

<div class="max-w-xl bg-white rounded-lg shadow p-6 space-y-3 text-sm">
    <p class="text-xs text-amber-600 bg-amber-50 rounded px-2 py-1 border border-amber-200">
        La revelación queda registrada en auditoría (DECISIONS.md D016).
    </p>
    <div><span class="text-gray-500">Equipo:</span> {{ $credential->equipment?->internal_code }} — {{ $credential->equipment?->brand }} {{ $credential->equipment?->model }}</div>
    <div><span class="text-gray-500">Etiqueta:</span> {{ $credential->label }}</div>

    <dl class="rounded border border-gray-200 divide-y divide-gray-100">
        <div class="flex justify-between px-3 py-2">
            <dt class="text-gray-500">Usuario</dt>
            <dd class="font-mono text-gray-900">{{ $credential->username_encrypted ?? '—' }}</dd>
        </div>
        <div class="flex justify-between px-3 py-2">
            <dt class="text-gray-500">Secreto</dt>
            <dd class="font-mono text-gray-900 select-all">{{ $credential->secret_encrypted ?? '—' }}</dd>
        </div>
    </dl>

    @if ($credential->notes_encrypted)
        <p class="text-gray-600"><span class="text-gray-500">Notas:</span> {{ $credential->notes }}</p>
    @endif
</div>
@endsection