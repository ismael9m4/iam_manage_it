@extends('layouts.app')
@section('title', 'Vincular identidad de Google Chat - '.config('app.name'))
@section('header-title', 'Vincular identidad de Google Chat')
@section('content')
<form method="POST" action="{{ route('chat.store') }}" class="bg-white rounded-lg shadow p-6 space-y-4">
    @csrf
    <div>
        <label for="external_user_id" class="block text-sm font-medium">ID externo de Google Chat *</label>
        <input id="external_user_id" name="external_user_id" value="{{ old('external_user_id') }}" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        <p class="mt-1 text-xs text-gray-500">Valor del campo <code>message.sender.name</code> (último segmento).</p>
        @error('external_user_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="user_id" class="block text-sm font-medium">Usuario interno</label>
            <select id="user_id" name="user_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin vincular —</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="client_id" class="block text-sm font-medium">Cliente (para crear tickets)</label>
            <select id="client_id" name="client_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">— Sin cliente —</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->displayName() }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div>
        <label for="display_name" class="block text-sm font-medium">Nombre visible</label>
        <input id="display_name" name="display_name" value="{{ old('display_name') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
    </div>
    @error('user_id') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
    <div class="flex gap-2">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Vincular</button>
        <a href="{{ route('chat.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm">Cancelar</a>
    </div>
</form>
@endsection
