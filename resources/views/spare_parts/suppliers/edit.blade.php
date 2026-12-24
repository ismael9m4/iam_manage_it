@extends('layouts.app')
@section('title', 'Editar '.$supplier->name.' - '.config('app.name'))
@section('header-title', 'Editar proveedor')
@section('content')
<div class="mb-4">
    <a href="{{ route('spare_parts.suppliers.show', $supplier) }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
</div>

<form method="POST" action="{{ route('spare_parts.suppliers.update', $supplier) }}" class="space-y-5">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-lg shadow p-6 space-y-4 max-w-2xl">
        <h3 class="text-lg font-semibold text-gray-800">Datos del proveedor</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Nombre *</label>
                <input type="text" name="name" value="{{ old('name', $supplier->name) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">CUIT / Tax ID</label>
                <input type="text" name="tax_id" value="{{ old('tax_id', $supplier->tax_id) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('tax_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Contacto</label>
                <input type="text" name="contact" value="{{ old('contact', $supplier->contact) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('contact')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Teléfono</label>
                <input type="text" name="phone" value="{{ old('phone', $supplier->phone) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('phone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" name="email" value="{{ old('email', $supplier->email) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Notas</label>
            <textarea name="notes" rows="3" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('notes', $supplier->notes) }}</textarea>
            @error('notes')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex justify-end">
        <button class="rounded bg-green-600 px-6 py-2 text-sm text-white hover:bg-green-700">Guardar cambios</button>
    </div>
</form>
@endsection