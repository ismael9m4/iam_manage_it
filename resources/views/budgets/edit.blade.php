@extends('layouts.app')

@section('title', 'Editar '.$budget->number.' - '.config('app.name'))
@section('header-title', 'Editar presupuesto '.$budget->number)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('budgets.show', $budget) }}"
           class="inline-flex items-center rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">
            &larr; Volver al presupuesto
        </a>
        <p class="text-sm text-gray-500">
            Destinatario actual: <span class="font-medium text-gray-700">{{ $budget->clientLabel() }}</span>
        </p>
    </div>

    @if (! $budget->isEditable())
        <div class="mb-4 rounded border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Este presupuesto ya fue enviado: los ítems y los valores quedan congelados (#29) y no puede modificarse.
        </div>
    @endif

    @include('budgets._form', ['budget' => $budget])
@endsection

@push('scripts')
    @include('budgets._script')
@endpush
