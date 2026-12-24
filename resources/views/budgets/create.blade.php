@extends('layouts.app')

@section('title', 'Nuevo presupuesto - '.config('app.name'))
@section('header-title', 'Nuevo presupuesto')

@section('content')
    <div class="mb-4">
        <a href="{{ route('budgets.index') }}"
           class="inline-flex items-center rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">
            &larr; Volver al listado
        </a>
    </div>

    @include('budgets._form', ['budget' => null])
@endsection

@push('scripts')
    @include('budgets._script')
@endpush
