<?php

use App\Http\Controllers\BudgetController;
use Illuminate\Support\Facades\Route;

// Presupuestos (Fase 6). Módulo dedicado: fuera del loop genérico de rutas.
// El binding {budget:ulid} exige ULID (D024/IDOR): 404 ante buscadores de IDs.
Route::prefix('budgets')
    ->as('budgets.')
    ->middleware(['web', 'auth', 'module.active:budgets'])
    ->group(function () {
        Route::get('/', [BudgetController::class, 'index'])
            ->name('index')
            ->middleware('permission:budgets.view');
        Route::get('/create', [BudgetController::class, 'create'])
            ->name('create')
            ->middleware('permission:budgets.create');
        Route::post('/', [BudgetController::class, 'store'])
            ->name('store')
            ->middleware('permission:budgets.create');

        Route::get('/{budget:ulid}', [BudgetController::class, 'show'])
            ->name('show')
            ->middleware('permission:budgets.view');
        Route::get('/{budget:ulid}/edit', [BudgetController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:budgets.update');
        Route::put('/{budget:ulid}', [BudgetController::class, 'update'])
            ->name('update')
            ->middleware('permission:budgets.update');
        Route::delete('/{budget:ulid}', [BudgetController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:budgets.delete');

        // Exportación PDF real (Dompdf); permiso de lectura, igual que el detalle (#2.6).
        Route::get('/{budget:ulid}/pdf', [BudgetController::class, 'pdf'])
            ->name('pdf')
            ->middleware('permission:budgets.view');

        // Acciones de dominio (STATE-MACHINES.md Budget): permiso exacto de cada transición.
        Route::post('/{budget:ulid}/send', [BudgetController::class, 'send'])
            ->name('send')
            ->middleware('permission:budgets.send');
        Route::post('/{budget:ulid}/approve', [BudgetController::class, 'approve'])
            ->name('approve')
            ->middleware('permission:budgets.approve');
        Route::post('/{budget:ulid}/reject', [BudgetController::class, 'reject'])
            ->name('reject')
            ->middleware('permission:budgets.reject');
        Route::post('/{budget:ulid}/convert', [BudgetController::class, 'convert'])
            ->name('convert')
            ->middleware('permission:budgets.convert');
    });
