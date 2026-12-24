<?php

use App\Http\Controllers\SparePartController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// Repuestos y proveedores (Fase 6, catálogo simple #28). Módulo dedicado.
Route::prefix('spare_parts')
    ->as('spare_parts.')
    ->middleware(['web', 'auth', 'module.active:spare_parts'])
    ->group(function () {
        // Proveedores ANTES de los bindings de repuesto (evita capturas de ruta).
        Route::get('/suppliers', [SupplierController::class, 'index'])
            ->name('suppliers.index')
            ->middleware('permission:spare_parts.view');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])
            ->name('suppliers.create')
            ->middleware('permission:spare_parts.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])
            ->name('suppliers.store')
            ->middleware('permission:spare_parts.create');
        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])
            ->name('suppliers.show')
            ->middleware('permission:spare_parts.view');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])
            ->name('suppliers.edit')
            ->middleware('permission:spare_parts.update');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])
            ->name('suppliers.update')
            ->middleware('permission:spare_parts.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])
            ->name('suppliers.destroy')
            ->middleware('permission:spare_parts.delete');

        Route::get('/', [SparePartController::class, 'index'])
            ->name('index')
            ->middleware('permission:spare_parts.view');
        Route::get('/create', [SparePartController::class, 'create'])
            ->name('create')
            ->middleware('permission:spare_parts.create');
        Route::post('/', [SparePartController::class, 'store'])
            ->name('store')
            ->middleware('permission:spare_parts.create');

        Route::get('/{spare_part}', [SparePartController::class, 'show'])
            ->name('show')
            ->middleware('permission:spare_parts.view');
        Route::get('/{spare_part}/edit', [SparePartController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:spare_parts.update');
        Route::put('/{spare_part}', [SparePartController::class, 'update'])
            ->name('update')
            ->middleware('permission:spare_parts.update');
        Route::delete('/{spare_part}', [SparePartController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:spare_parts.delete');
    });
