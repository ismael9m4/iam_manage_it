@extends('layouts.app')
@section('title', 'Editar '.$part->code.' - '.config('app.name'))
@section('header-title', 'Editar repuesto '.$part->code)
@section('content')
<div class="mb-4">
    <a href="{{ route('spare_parts.show', $part) }}" class="rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">&larr; Volver</a>
</div>

<form method="POST" action="{{ route('spare_parts.update', $part) }}" class="space-y-5">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-lg shadow p-6 space-y-4 max-w-2xl">
        <h3 class="text-lg font-semibold text-gray-800">Datos del repuesto</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Código *</label>
                <input type="text" name="code" value="{{ old('code', $part->code) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Nombre *</label>
                <input type="text" name="name" value="{{ old('name', $part->name) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Categoría</label>
                <input type="text" name="category" value="{{ old('category', $part->category) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('category')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Marca compatible</label>
                <input type="text" name="compatible_brand" value="{{ old('compatible_brand', $part->compatible_brand) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('compatible_brand')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Costo</label>
                <input type="number" step="0.01" min="0" name="cost" value="{{ old('cost', $part->cost) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('cost')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Precio</label>
                <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $part->price) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Stock</label>
                <input type="number" min="0" name="stock" value="{{ old('stock', $part->stock) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('stock')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Stock mínimo</label>
                <input type="number" min="0" name="min_stock" value="{{ old('min_stock', $part->min_stock) }}" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                @error('min_stock')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Proveedor</label>
                <select name="supplier_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Sin proveedor —</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('supplier_id', $part->supplier_id) == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                @error('supplier_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="active" value="1" @checked($part->active) class="rounded border-gray-300"> Activo
        </label>
        <p class="text-xs text-gray-500">Desactive para dar de baja el repuesto conservando la trazabilidad (los presupuestos que lo referencian no se borran al estar inactivo).</p>
    </div>

    <div class="flex justify-end">
        <button class="rounded bg-green-600 px-6 py-2 text-sm text-white hover:bg-green-700">Guardar cambios</button>
    </div>
</form>
@endsection