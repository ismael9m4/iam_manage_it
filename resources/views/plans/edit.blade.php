@extends('layouts.app')
@section('title', 'Editar plan - '.config('app.name'))
@section('header-title', 'Editar plan')
@section('content')
<form method="POST" action="{{ route('affiliations.plans.update', $plan) }}"
      x-data="{ items: @json($plan->items->map(fn ($i) => ['equipment_type_id' => $i->equipment_type_id, 'quantity' => $i->quantity])) }">
    @csrf
    @method('PUT')

    <x-validation-summary entity="el plan" />

    <div class="bg-white rounded-lg shadow p-6 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-700 mb-1">Nombre *</label>
                <input type="text" name="name" value="{{ old('name', $plan->name) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('name')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm text-gray-700 mb-1">Precio mensual *</label>
                <input type="number" step="0.01" min="0.01" name="monthly_price" value="{{ old('monthly_price', $plan->monthly_price) }}"
                       class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('monthly_price')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2 rounded bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-800">
                Cambiar el precio o la cobertura del plan no altera las afiliaciones ya vigentes:
                su <strong>monthly_amount queda congelado al contratar</strong> (D023). El nuevo precio
                solo aplica a afiliaciones creadas después de este cambio.
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm text-gray-700 mb-1">Descripción</label>
                <textarea name="description" rows="3" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('description', $plan->description) }}</textarea>
                <x-input-error field="description" />
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold text-gray-800">Límites por tipo de equipo (plan_items)</h3>
                <button type="button" class="text-sm text-blue-600 hover:underline"
                        @click="items.push({ equipment_type_id: '', quantity: 1 })">
                    + Agregar tipo
                </button>
            </div>

            <template x-for="(item, index) in items" :key="index">
                <div class="grid grid-cols-[1fr_120px_auto] gap-2 mb-2 items-center">
                    <select x-model="item.equipment_type_id" :name="`items[${index}][equipment_type_id]`"
                            class="rounded border border-gray-300 px-3 py-2 text-sm w-full">
                        <option value="">— Seleccionar —</option>
                        @foreach ($equipmentTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" min="1" x-model="item.quantity" :name="`items[${index}][quantity]`"
                           class="rounded border border-gray-300 px-3 py-2 text-sm">
                    <button type="button" class="text-red-600 hover:underline text-sm"
                            @click="items.splice(index, 1)">Quitar</button>
                </div>
            </template>
            @error('items')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="active" value="1" @checked(old('active', $plan->active))>
                <span>Activo</span>
            </label>
        </div>

        <div class="flex gap-2">
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Guardar</button>
            <a href="{{ route('affiliations.plans.show', $plan) }}" class="rounded bg-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-300">Cancelar</a>
        </div>
    </div>
</form>
@endsection
