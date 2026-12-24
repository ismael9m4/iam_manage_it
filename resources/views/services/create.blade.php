@extends('layouts.app')
@section('title', 'Nuevo servicio - '.config('app.name'))
@section('header-title', 'Nuevo servicio')
@section('content')
<form method="POST" action="{{ route('services.store') }}" class="max-w-3xl bg-white rounded-lg shadow p-6 space-y-5"
      x-data="{
        clientId: {{ (int) old('client_id', 0) }},
        specialistId: {{ (int) old('specialist_id', 0) }},
        scheduledDate: @js(old('scheduled_date', '')),
        selected: @js(array_map('intval', old('equipment_ids', []))),
        equipment: @js($equipment->map(fn ($e) => [
            'id' => $e->id,
            'text' => $e->internal_code.' — '.$e->brand.' '.$e->model.' ('.($e->ownerClient?->displayName() ?? 'sin propietario').')',
            'owner_client_id' => $e->owner_client_id,
        ])->values()),
        visibleEquipment() {
            return this.clientId === 0
                ? this.equipment
                : this.equipment.filter((e) => e.owner_client_id === null || e.owner_client_id === this.clientId);
        },
        toggleSelected(id) {
            if (this.selected.includes(id)) {
                this.selected = this.selected.filter((v) => v !== id);
            } else {
                this.selected.push(id);
            }
        },
        derivedStatus() {
            if (this.scheduledDate && this.specialistId) return 'Asignado';
            if (this.scheduledDate) return 'Programado';
            return 'Pendiente';
        },
      }">
    @csrf

    <x-validation-summary entity="el servicio" />

    <p class="rounded bg-gray-50 border border-gray-200 px-3 py-2 text-sm text-gray-600">
        Estado resultante: <strong x-text="derivedStatus()"></strong>
        <span class="text-xs">(sin fecha queda Pendiente; con fecha, Programado; con fecha y técnico, Asignado)</span>
    </p>

    <div>
        <label class="block text-sm font-medium text-gray-700">Cliente *</label>
        <select name="client_id" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm" x-model.number="clientId">
            <option value="0">Seleccione...</option>
            @foreach ($clients as $client)
                <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->displayName() }}</option>
            @endforeach
        </select>
        @error('client_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700">Tipo</label>
            <select name="service_type" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @foreach (\App\Enums\ServiceType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('service_type', 'corrective') == $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">Prioridad</label>
            <select name="priority" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @foreach (\App\Enums\ServicePriority::cases() as $p)
                    <option value="{{ $p->value }}" @selected(old('priority', 'normal') == $p->value)>{{ $p->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700">Fecha solicitado</label>
            <input type="datetime-local" name="requested_at" value="{{ old('requested_at', now()->format('Y-m-d\TH:i')) }}"
                   class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            <x-input-error field="requested_at" />
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">Fecha programada (opcional)</label>
            <input type="date" name="scheduled_date" value="{{ old('scheduled_date') }}" x-model="scheduledDate"
                   class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            <x-input-error field="scheduled_date" />
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">Hora programada (opcional)</label>
            <input type="time" name="scheduled_time" value="{{ old('scheduled_time') }}"
                   class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
            <x-input-error field="scheduled_time" />
        </div>
    </div>

    @if ($canAssign)
        <div>
            <label class="block text-sm font-medium text-gray-700">Especialista / Técnico (opcional)</label>
            <p class="text-xs text-gray-500 mt-0.5">Requiere informar la fecha de programación.</p>
            <select name="specialist_id" x-model.number="specialistId"
                    class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                <option value="">Sin asignar</option>
                @foreach ($specialists as $specialist)
                    <option value="{{ $specialist->id }}" @selected(old('specialist_id') == $specialist->id)>{{ $specialist->displayName() }}</option>
                @endforeach
            </select>
            <x-input-error field="specialist_id" />
        </div>
    @endif

    <div>
        <label class="block text-sm font-medium text-gray-700">Descripción del problema</label>
        <textarea name="problem_description" rows="3" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('problem_description') }}</textarea>
        <x-input-error field="problem_description" />
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Observaciones (opcional)</label>
        <textarea name="observations" rows="2" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('observations') }}</textarea>
        <x-input-error field="observations" />
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Domicilio de visita (opcional)</label>
        <input type="text" name="visit_address" value="{{ old('visit_address') }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
        <x-input-error field="visit_address" />
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Equipos afectados</label>
        <p class="text-xs text-gray-500 mt-0.5">Solo se listan los equipos del cliente seleccionado (y los sin propietario).</p>
        @if ($equipment->isEmpty())
            <p class="mt-1 text-sm text-gray-500">No hay equipos registrados.</p>
        @else
            <div class="mt-2 max-h-52 overflow-y-auto rounded border border-gray-200 p-2">
                <template x-for="item in visibleEquipment()" :key="item.id">
                    <label class="flex items-center gap-2 py-1 text-sm">
                        <input type="checkbox" name="equipment_ids[]" :value="item.id"
                               :checked="selected.includes(item.id)"
                               @change="toggleSelected(item.id)">
                        <span x-text="item.text"></span>
                    </label>
                </template>
                <p class="py-2 text-sm text-gray-400" x-show="visibleEquipment().length === 0">No hay equipos para este cliente.</p>
            </div>
        @endif
        @error('contact') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        @error('equipment_ids.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="flex items-center gap-3">
        <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Registrar servicio</button>
        <a href="{{ route('services.index') }}" class="text-sm text-gray-600">Cancelar</a>
    </div>
</form>
@endsection
