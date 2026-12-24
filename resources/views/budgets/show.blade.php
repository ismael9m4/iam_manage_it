@extends('layouts.app')
@section('title', $budget->number.' - Presupuestos - '.config('app.name'))
@section('header-title', 'Presupuesto '.$budget->number)

@section('content')
    {{-- Acciones: el documento de presupuesto se muestra como "document" (estructura
         exigida en POST-F9 BUDGET #1) y la exportación PDF real en budgets.pdf. --}}
    <div class="mx-auto mb-4 flex w-full max-w-4xl flex-wrap items-center gap-2 print:hidden">
        <a href="{{ route('budgets.index') }}"
           class="inline-flex items-center rounded bg-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-300">
            &larr; Volver
        </a>

        @can('update', $budget)
            @if ($budget->isEditable())
                <a href="{{ route('budgets.edit', $budget) }}"
                   class="inline-flex items-center rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">
                    Editar
                </a>
            @endif
        @endcan

        @can('view', $budget)
            <a href="{{ route('budgets.pdf', $budget) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1 rounded bg-gray-800 px-3 py-1.5 text-sm text-white hover:bg-gray-900">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
                </svg>
                Exportar PDF
            </a>
        @endcan

        @can('delete', $budget)
            @if ($budget->isEditable())
                <button type="button"
                        class="inline-flex items-center rounded bg-red-600 px-3 py-1.5 text-sm text-white hover:bg-red-700"
                        onclick="if (confirm('¿Eliminar este presupuesto en borrador?')) document.getElementById('delete-budget-form').submit();">
                    Eliminar
                </button>
                <form id="delete-budget-form" method="POST" action="{{ route('budgets.destroy', $budget) }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        @endcan
    </div>

    @include('budgets.document', [
        'budget' => $budget,
        'organization' => $organization,
    ])
@endsection
