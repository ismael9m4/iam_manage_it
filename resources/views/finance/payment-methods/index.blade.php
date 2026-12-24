@extends('layouts.app')
@section('title', 'Métodos de pago - '.config('app.name'))
@section('header-title', 'Métodos de pago')
@section('content')
<div class="mb-4 flex justify-end">
    @can('manage', \App\Models\PaymentMethod::class)
        <a href="{{ route('financial.payment-methods.create') }}" class="inline-block rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">+ Nuevo método</a>
    @endcan
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Nombre</th>
                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Activo</th>
                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($methods as $method)
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-900">{{ $method->name }}</td>
                    <td class="px-4 py-2 text-center">
                        <span class="rounded px-2 py-0.5 text-xs {{ $method->active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $method->active ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-center">
                        @if($method->active)
                            @can('manage', $method)
                                <form method="POST" action="{{ route('financial.payment-methods.destroy', $method) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded bg-red-600 px-2 py-1 text-xs text-white hover:bg-red-700">Desactivar</button>
                                </form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 py-8 text-center text-gray-500">No hay métodos de pago.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
