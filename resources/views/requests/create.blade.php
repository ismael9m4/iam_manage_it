@extends('layouts.app')
@section('title', 'Nueva solicitud - '.config('app.name'))
@section('header-title', 'Nueva solicitud')
@section('content')
<form method="POST" action="{{ route('requests.store') }}" class="bg-white rounded-lg shadow p-6 space-y-4">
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
            <label for="type" class="block text-sm font-medium">Tipo *</label>
            <select id="type" name="type" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Seleccionar —</option>
                @foreach (\App\Enums\RequestType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            @error('type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <div>
        <label for="description" class="block text-sm font-medium">Descripción *</label>
        <textarea id="description" name="description" rows="4" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
        @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div class="flex gap-2">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Crear solicitud</button>
        <a href="{{ route('requests.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm">Cancelar</a>
    </div>
</form>
@endsection
