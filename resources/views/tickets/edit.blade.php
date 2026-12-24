@extends('layouts.app')
@section('title', 'Editar ticket '.$ticket->number.' - '.config('app.name'))
@section('header-title', 'Editar ticket '.$ticket->number)
@section('content')
<form method="POST" action="{{ route('tickets.update', $ticket) }}" class="bg-white rounded-lg shadow p-6 space-y-4">
    @csrf
    @method('PUT')
    <div>
        <label for="subject" class="block text-sm font-medium">Asunto *</label>
        <input id="subject" name="subject" value="{{ old('subject', $ticket->subject) }}" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('subject') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="description" class="block text-sm font-medium">Descripción</label>
        <textarea id="description" name="description" rows="4" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('description', $ticket->description) }}</textarea>
    </div>
    <div>
        <label for="priority" class="block text-sm font-medium">Prioridad</label>
        <select id="priority" name="priority" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            @foreach (\App\Enums\TicketPriority::cases() as $priority)
                <option value="{{ $priority->value }}" @selected(old('priority', $ticket->priority?->value) === $priority->value)>{{ $priority->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex gap-2">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Guardar</button>
        <a href="{{ route('tickets.show', $ticket) }}" class="rounded bg-gray-200 px-4 py-2 text-sm">Cancelar</a>
    </div>
</form>
@endsection
