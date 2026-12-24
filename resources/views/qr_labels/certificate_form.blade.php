@extends('layouts.app')
@section('title', 'Certificado de relevamiento - '.config('app.name'))
@section('header-title', 'Certificado de relevamiento')
@section('content')
<form method="POST" action="{{ route('qr_labels.certificate.generate') }}">
    @csrf
    <div class="bg-white rounded-lg shadow p-6 space-y-6 max-w-2xl">
        <p class="text-sm text-gray-600">Genera un PDF A4 con el resumen y detalle de los equipos relevados (#62).</p>

        <div>
            <label class="block text-sm text-gray-700 mb-1">Alcance *</label>
            <select name="scope" id="scope" class="w-full rounded border border-gray-300 px-3 py-2 text-sm" required
                    onchange="document.querySelectorAll('[data-scope]').forEach(el => el.style.display = el.dataset.scope === this.value ? '' : 'none')">
                <option value="all">Todas las unidades</option>
                <option value="equipment">Equipo individual</option>
                <option value="collection">Colección (por tipo)</option>
                <option value="client">Por cliente</option>
            </select>
            @error('scope')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div data-scope="equipment" style="display:none">
            <label class="block text-sm text-gray-700 mb-1">Equipo</label>
            <input type="text" name="equipment_id" placeholder="ID único del equipo"
                   class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
        </div>

        <div data-scope="collection" style="display:none">
            <label class="block text-sm text-gray-700 mb-1">Tipo de equipo</label>
            <select name="type_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Seleccionar —</option>
                @foreach ($types as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </div>

        <div data-scope="client" style="display:none">
            <label class="block text-sm text-gray-700 mb-1">Cliente</label>
            <select name="client_id" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Seleccionar —</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}">{{ $client->displayName() }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-3">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Generar PDF</button>
            <a href="{{ route('qr_labels.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
        </div>
    </div>
</form>
@endsection