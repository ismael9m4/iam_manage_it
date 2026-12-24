@extends('layouts.app')

@section('title', 'Editar técnico - '.config('app.name'))
@section('header-title', 'Editar técnico')

@section('content')
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('specialists.show', $specialist) }}"
               class="inline-flex items-center rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">
                &larr; Volver al técnico
            </a>
            <p class="text-sm text-gray-500">{{ $specialist->displayName() }}</p>
        </div>

        <form method="POST" action="{{ route('specialists.update', $specialist) }}" class="space-y-6 rounded-lg bg-white p-6 shadow">
            @csrf
            @method('PUT')

            <x-validation-summary entity="el técnico" />

            {{-- Identificación --}}
            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold uppercase tracking-wide text-gray-500">Identificación</legend>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700">Nombre *</label>
                        <input id="first_name" type="text" name="first_name" value="{{ old('first_name', $specialist->first_name) }}" required
                               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <x-input-error field="first_name" />
                    </div>

                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700">Apellido *</label>
                        <input id="last_name" type="text" name="last_name" value="{{ old('last_name', $specialist->last_name) }}" required
                               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <x-input-error field="last_name" />
                    </div>

                    <div>
                        <label for="dni" class="block text-sm font-medium text-gray-700">DNI <span class="font-normal text-gray-500">(opcional)</span></label>
                        <input id="dni" type="text" name="dni" value="{{ old('dni', $specialist->dni) }}"
                               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <x-input-error field="dni" />
                    </div>

                    <div>
                        <label for="professional_type" class="block text-sm font-medium text-gray-700">Tipo profesional</label>
                        <select id="professional_type" name="professional_type"
                                class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            <option value="">— Sin tipo —</option>
                            @foreach (\App\Enums\SpecialistProfessionalType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('professional_type', $specialist->professional_type?->value) === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error field="professional_type" />
                    </div>

                    <div>
                        <label for="specialty" class="block text-sm font-medium text-gray-700">Especialidad <span class="font-normal text-gray-500">(opcional)</span></label>
                        <input id="specialty" type="text" name="specialty" value="{{ old('specialty', $specialist->specialty) }}"
                               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <x-input-error field="specialty" />
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700">Estado</label>
                        <select id="status" name="status"
                                class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            <option value="active" @selected(old('status', $specialist->status) === 'active')>Activo</option>
                            <option value="inactive" @selected(old('status', $specialist->status) === 'inactive')>Inactivo</option>
                        </select>
                        <x-input-error field="status" />
                    </div>
                </div>
            </fieldset>

            {{-- Contacto --}}
            <fieldset class="space-y-4 border-t border-gray-100 pt-6">
                <legend class="text-sm font-semibold uppercase tracking-wide text-gray-500">Contacto</legend>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Email <span class="font-normal text-gray-500">(opcional)</span></label>
                        <input id="email" type="email" name="email" value="{{ old('email', $specialist->email) }}"
                               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <x-input-error field="email" />
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700">Teléfono</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone', $specialist->phone) }}"
                               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <x-input-error field="phone" />
                    </div>

                    <div>
                        <label for="mobile" class="block text-sm font-medium text-gray-700">Móvil</label>
                        <input id="mobile" type="text" name="mobile" value="{{ old('mobile', $specialist->mobile) }}"
                               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <x-input-error field="mobile" />
                    </div>
                </div>

                <p class="text-xs text-gray-500">Debe cargar al menos un teléfono o un móvil.</p>
                <x-input-error field="contact" class="-mt-3" />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="address" class="block text-sm font-medium text-gray-700">Dirección <span class="font-normal text-gray-500">(opcional)</span></label>
                        <input id="address" type="text" name="address" value="{{ old('address', $specialist->address) }}"
                               class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <x-input-error field="address" />
                    </div>

                    <div>
                        <label for="user_id" class="block text-sm font-medium text-gray-700">Usuario del sistema <span class="font-normal text-gray-500">(opcional)</span></label>
                        <select id="user_id" name="user_id"
                                class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            <option value="">— Sin usuario —</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected((string) old('user_id', $specialist->user_id) === (string) $user->id)>{{ $user->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error field="user_id" />
                    </div>
                </div>
            </fieldset>

            {{-- Otros datos --}}
            <fieldset class="space-y-4 border-t border-gray-100 pt-6">
                <legend class="text-sm font-semibold uppercase tracking-wide text-gray-500">Otros datos</legend>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <span class="block text-sm font-medium text-gray-700">Movilidad</span>
                        <label class="mt-1 inline-flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="has_mobility" value="1" @checked(old('has_mobility', $specialist->has_mobility))
                                   class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>Tiene movilidad propia (vehículo)</span>
                        </label>
                        <x-input-error field="has_mobility" />
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700">Notas <span class="font-normal text-gray-500">(opcional)</span></label>
                    <textarea id="notes" name="notes" rows="3"
                              class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">{{ old('notes', $specialist->notes) }}</textarea>
                    <x-input-error field="notes" />
                </div>
            </fieldset>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-4">
                <a href="{{ route('specialists.show', $specialist) }}"
                   class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
                <button type="submit"
                        class="rounded bg-blue-600 px-6 py-2 text-sm text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
