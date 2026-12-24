@extends('layouts.app')
@section('title', 'Nuevo cliente - '.config('app.name'))
@section('header-title', 'Nuevo cliente')
@section('content')
<form method="POST" action="{{ route('clients.store') }}" x-data="{ type: @js(old('type', 'person')) }">
    @csrf

    <x-validation-summary entity="el cliente" />

    <div class="bg-white rounded-lg shadow p-6 space-y-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de cliente</label>
            <div class="flex gap-4">
                <label class="inline-flex items-center gap-2">
                    <input type="radio" name="type" value="person" x-model="type" @checked(old('type', 'person') === 'person')>
                    <span>Persona</span>
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="radio" name="type" value="company" x-model="type" @checked(old('type') === 'company')>
                    <span>Empresa</span>
                </label>
            </div>
            @error('type')<p class="text-red-600 text-xs mt-1" id="field-type">{{ $message }}</p>@enderror
        </div>

        {{-- Persona --}}
        <div x-show="type === 'person'" x-cloak>
            <h3 class="text-sm font-semibold text-gray-800 mb-2">Datos personales</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Nombre *</label>
                    <input type="text" name="first_name" value="{{ old('first_name') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @error('first_name')<p class="text-red-600 text-xs mt-1" id="field-first_name">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Apellido</label>
                    <input type="text" name="last_name" value="{{ old('last_name') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="last_name" />
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">DNI</label>
                    <input type="text" name="dni" value="{{ old('dni') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="dni" />
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Fecha de nacimiento</label>
                    <input type="date" name="birthdate" value="{{ old('birthdate') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="birthdate" />
                </div>
            </div>
        </div>

        {{-- Empresa --}}
        <div x-show="type === 'company'" x-cloak>
            <h3 class="text-sm font-semibold text-gray-800 mb-2">Datos de la empresa</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Razón social *</label>
                    <input type="text" name="company_name" value="{{ old('company_name') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @error('company_name')<p class="text-red-600 text-xs mt-1" id="field-company_name">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Nombre comercial</label>
                    <input type="text" name="trade_name" value="{{ old('trade_name') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="trade_name" />
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">CUIT</label>
                    <input type="text" name="cuit" value="{{ old('cuit') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="cuit" />
                </div>
            </div>
        </div>

        <div>
            <h3 class="text-sm font-semibold text-gray-800 mb-2">Contacto principal</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="email" />
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Teléfono</label>
                    <input type="text" name="phone" value="{{ old('phone') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="phone" />
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Celular</label>
                    <input type="text" name="mobile" value="{{ old('mobile') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="mobile" />
                </div>
            </div>
        </div>

        <div>
            <h3 class="text-sm font-semibold text-gray-800 mb-2">Domicilio</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm text-gray-700 mb-1">Calle</label>
                    <input type="text" name="address_street" value="{{ old('address_street') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="address_street" />
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Ciudad</label>
                    <input type="text" name="address_city" value="{{ old('address_city') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="address_city" />
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Provincia</label>
                    <input type="text" name="address_province" value="{{ old('address_province') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="address_province" />
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Código postal</label>
                    <input type="text" name="address_postal_code" value="{{ old('address_postal_code') }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error field="address_postal_code" />
                </div>
                <div>
                    <label class="block text-sm text-gray-700 mb-1">País</label>
                    <select name="address_country" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                        <option value="">— Sin país —</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->code }}" @selected(old('address_country') === $country->code)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                    @error('address_country')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold text-gray-800">Contactos adicionales</h3>
                <button type="button" class="text-sm text-blue-600 hover:underline" @click="$refs.extraContacts.hidden = !$refs.extraContacts.hidden">+ Agregar</button>
            </div>
            <div x-ref="extraContacts" hidden>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <input type="text" name="contacts[0][name]" placeholder="Nombre" class="rounded border border-gray-300 px-3 py-2 text-sm">
                    <input type="text" name="contacts[0][role]" placeholder="Rol" class="rounded border border-gray-300 px-3 py-2 text-sm">
                    <input type="email" name="contacts[0][email]" placeholder="Email" class="rounded border border-gray-300 px-3 py-2 text-sm">
                    <input type="text" name="contacts[0][phone]" placeholder="Teléfono" class="rounded border border-gray-300 px-3 py-2 text-sm">
                </div>
                <x-input-error field="contacts.0.name" />
                <x-input-error field="contacts.0.role" />
                <x-input-error field="contacts.0.email" />
                <x-input-error field="contacts.0.phone" />
            </div>
        </div>

        <div class="flex gap-2">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Guardar</button>
            <a href="{{ route('clients.index') }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </div>
</form>
@endsection
