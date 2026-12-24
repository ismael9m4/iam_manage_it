<?php

use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('services')
    ->as('services.')
    ->middleware(['web', 'auth', 'module.active:services'])
    ->group(function () {
        Route::get('/', [ServiceController::class, 'index'])
            ->name('index')
            ->middleware('permission:services.view');
        Route::get('/create', [ServiceController::class, 'create'])
            ->name('create')
            ->middleware('permission:services.create');
        Route::post('/', [ServiceController::class, 'store'])
            ->name('store')
            ->middleware('permission:services.create');

        Route::get('/{service:ulid}', [ServiceController::class, 'show'])
            ->name('show')
            ->middleware('permission:services.view');
        Route::get('/{service:ulid}/edit', [ServiceController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:services.update');
        Route::put('/{service:ulid}', [ServiceController::class, 'update'])
            ->name('update')
            ->middleware('permission:services.update');

        // Acciones de dominio (STATE-MACHINES.md Service). El middleware exige services.update
        // como base; el FormRequest valida además el permiso específico de la transición.
        Route::patch('/{service:ulid}/schedule', [ServiceController::class, 'schedule'])
            ->name('schedule')
            ->middleware('permission:services.update');
        Route::post('/{service:ulid}/assign', [ServiceController::class, 'assign'])
            ->name('assign')
            ->middleware('permission:services.assign');
        Route::post('/{service:ulid}/reassign', [ServiceController::class, 'reassign'])
            ->name('reassign')
            ->middleware('permission:services.assign');
        Route::patch('/{service:ulid}/status', [ServiceController::class, 'changeStatus'])
            ->name('status')
            ->middleware('permission:services.update');
    });
