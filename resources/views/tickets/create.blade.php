@extends('layouts.app')
@section('title', 'Nuevo ticket - '.config('app.name'))
@section('header-title', 'Nuevo ticket')
@section('content')
<form method="POST" action="{{ route('tickets.store') }}" class="bg-white rounded-lg shadow p-6 space-y-4">
    @csrf
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="client_id" class="block text-sm font-medium">Cliente *</label>
            <select id="client_id" name="client_id" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Seleccionar —</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->displayName() }}</option>
                @endforeach
            </select>
            @error('client_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="equipment_id" class="block text-sm font-medium">Equipo</label>
            <select id="equipment_id" name="equipment_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin equipo —</option>
                @foreach ($equipment as $item)
                    <option value="{{ $item->id }}" @selected(old('equipment_id') == $item->id)>{{ $item->internal_code }}</option>
                @endforeach
            </select>
            @error('equipment_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="site_id" class="block text-sm font-medium">Sede</label>
            <select id="site_id" name="site_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin sede —</option>
                @foreach ($sites as $site)
                    <option value="{{ $site->id }}" @selected(old('site_id') == $site->id)>{{ $site->name }}</option>
                @endforeach
            </select>
            @error('site_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="priority" class="block text-sm font-medium">Prioridad</label>
            <select id="priority" name="priority" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @foreach (\App\Enums\TicketPriority::cases() as $priority)
                    <option value="{{ $priority->value }}" @selected(old('priority', 'normal') === $priority->value)>{{ $priority->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div>
        <label for="subject" class="block text-sm font-medium">Asunto *</label>
        <input id="subject" name="subject" value="{{ old('subject') }}" required
               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('subject') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="description" class="block text-sm font-medium">Descripción</label>
        <textarea id="description" name="description" rows="4" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label for="due_at" class="block text-sm font-medium">Vencimiento</label>
            <input type="datetime-local" id="due_at" name="due_at" value="{{ old('due_at') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="sla_due_at" class="block text-sm font-medium">SLA</label>
            <input type="datetime-local" id="sla_due_at" name="sla_due_at" value="{{ old('sla_due_at') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        </div>
        @can('tickets.assign')
            <div>
                <label for="responsible_user_id" class="block text-sm font-medium">Responsable inicial</label>
                <select id="responsible_user_id" name="responsible_user_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Sin asignar —</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('responsible_user_id') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
        @endcan
    </div>
    <div class="flex gap-2">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Crear ticket</button>
        <a href="{{ route('tickets.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm">Cancelar</a>
    </div>
</form>
@endsection
