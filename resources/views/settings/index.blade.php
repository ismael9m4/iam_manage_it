@extends('layouts.app')
@section('title', 'Configuración - '.config('app.name'))
@section('header-title', 'Configuración')
@section('content')
@can('update', \App\Models\Setting::class)
<form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
    @csrf
    @method('PUT')

    @foreach ($groups as $group)
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-800">{{ $group['label'] }}</h2>
            <div class="mt-4 space-y-4">
                @foreach ($group['settings'] as $setting)
                    <div>
                        <label for="{{ $setting['key'] }}" class="block text-sm font-medium text-gray-700">{{ $setting['label'] }}</label>

                        @if ($setting['type'] === 'bool')
                            <label class="mt-1 flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="{{ $setting['key'] }}" value="1"
                                       @checked(old($setting['key'], (bool) $setting['value'])) class="rounded border-gray-300">
                                Habilitado
                            </label>
                        @elseif ($setting['type'] === 'array')
                            <textarea id="{{ $setting['key'] }}" name="{{ $setting['key'] }}"
                                      rows="2" class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old($setting['key'], is_array($setting['value']) ? implode(', ', $setting['value']) : $setting['value']) }}</textarea>
                            <p class="mt-1 text-xs text-gray-500">Valores separados por coma.</p>
                        @else
                            <input id="{{ $setting['key'] }}" name="{{ $setting['key'] }}"
                                   value="{{ old($setting['key'], $setting['value']) }}"
                                   type="{{ $setting['type'] === 'int' || $setting['type'] === 'numeric' ? 'number' : 'text' }}"
                                   step="{{ $setting['type'] === 'numeric' ? '0.01' : '1' }}"
                                   class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
                        @endif

                        @error($setting['key']) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    <div>
        <button class="rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">Guardar configuración</button>
    </div>
</form>
@else
    @foreach ($groups as $group)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-800">{{ $group['label'] }}</h2>
            <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                @foreach ($group['settings'] as $setting)
                    <div>
                        <dt class="text-xs font-semibold text-gray-500 uppercase">{{ $setting['label'] }}</dt>
                        <dd class="mt-1 text-gray-900">
                            {{ is_array($setting['value']) ? implode(', ', $setting['value']) : (is_bool($setting['value']) ? ($setting['value'] ? 'Sí' : 'No') : $setting['value']) }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endforeach
@endcan
@endsection