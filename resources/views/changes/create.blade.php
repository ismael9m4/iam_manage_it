@extends('layouts.app')
@section('title', 'Nuevo cambio - '.config('app.name'))
@section('header-title', 'Nuevo cambio')
@section('content')
<form method="POST" action="{{ route('changes.store') }}" class="bg-white rounded-lg shadow p-6 space-y-4">
    @csrf
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="ticket_id" class="block text-sm font-medium">Ticket relacionado</label>
            <select id="ticket_id" name="ticket_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin ticket —</option>
                @foreach ($tickets as $ticket)
                    <option value="{{ $ticket->id }}" @selected(old('ticket_id') == $ticket->id)>{{ $ticket->number }} · {{ $ticket->subject }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="request_id" class="block text-sm font-medium">Solicitud relacionada</label>
            <select id="request_id" name="request_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin solicitud —</option>
                @foreach ($requests as $request)
                    <option value="{{ $request->id }}" @selected(old('request_id') == $request->id)>{{ $request->number }} · {{ $request->type }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="client_id" class="block text-sm font-medium">Cliente</label>
            <select id="client_id" name="client_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin cliente —</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->displayName() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="site_id" class="block text-sm font-medium">Sede</label>
            <select id="site_id" name="site_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin sede —</option>
                @foreach ($sites as $site)
                    <option value="{{ $site->id }}" @selected(old('site_id') == $site->id)>{{ $site->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="equipment_id" class="block text-sm font-medium">Equipo</label>
            <select id="equipment_id" name="equipment_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin equipo —</option>
                @foreach ($equipment as $item)
                    <option value="{{ $item->id }}" @selected(old('equipment_id') == $item->id)>{{ $item->internal_code }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="risk" class="block text-sm font-medium">Riesgo</label>
            <select id="risk" name="risk" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @foreach (\App\Enums\ChangeRisk::cases() as $risk)
                    <option value="{{ $risk->value }}" @selected(old('risk', 'low') === $risk->value)>{{ $risk->label() }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-500">Riesgo alto requiere aprobación de administrador.</p>
        </div>
    </div>
    <div>
        <label for="title" class="block text-sm font-medium">Título *</label>
        <input id="title" name="title" value="{{ old('title') }}" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="description" class="block text-sm font-medium">Descripción</label>
        <textarea id="description" name="description" rows="4" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
    </div>
    <div class="flex gap-2">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Registrar cambio</button>
        <a href="{{ route('changes.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm">Cancelar</a>
    </div>
</form>
@endsection
