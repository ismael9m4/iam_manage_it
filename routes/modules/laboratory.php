<?php

use App\Http\Controllers\LaboratoryController;
use App\Http\Controllers\LaboratoryCredentialController;
use Illuminate\Support\Facades\Route;

Route::prefix('laboratory')
    ->as('laboratory.')
    ->middleware(['web', 'auth', 'module.active:laboratory'])
    ->group(function () {
        Route::get('/', [LaboratoryController::class, 'index'])
            ->name('index')
            ->middleware('permission:laboratory.view');
        Route::get('/create', [LaboratoryController::class, 'create'])
            ->name('create')
            ->middleware('permission:laboratory.create');
        Route::post('/', [LaboratoryController::class, 'store'])
            ->name('store')
            ->middleware('permission:laboratory.create');

        // Credenciales POR EQUIPO (D011, SECURITY.md). Van ANTES de las rutas con
        // binding {entry:ulid} para que /credentials no sea capturada por /{entry:ulid}.
        Route::get('/credentials', [LaboratoryCredentialController::class, 'index'])
            ->name('credentials.index')
            ->middleware('permission:laboratory.view');
        Route::get('/credentials/create', [LaboratoryCredentialController::class, 'create'])
            ->name('credentials.create')
            ->middleware('permission:laboratory.create');
        Route::post('/credentials', [LaboratoryCredentialController::class, 'store'])
            ->name('credentials.store')
            ->middleware('permission:laboratory.create');
        Route::get('/credentials/{credential}', [LaboratoryCredentialController::class, 'show'])
            ->name('credentials.show')
            ->middleware('permission:laboratory.view');
        Route::get('/credentials/{credential}/edit', [LaboratoryCredentialController::class, 'edit'])
            ->name('credentials.edit')
            ->middleware('permission:laboratory.update');
        Route::put('/credentials/{credential}', [LaboratoryCredentialController::class, 'update'])
            ->name('credentials.update')
            ->middleware('permission:laboratory.update');
        Route::delete('/credentials/{credential}', [LaboratoryCredentialController::class, 'destroy'])
            ->name('credentials.destroy')
            ->middleware('permission:laboratory.delete');

        // Revelación de secretos: permiso específico laboratory.credentials.reveal
        // + policy (defensa en profundidad). Se audita en el servicio.
        Route::post('/credentials/{credential}/reveal', [LaboratoryCredentialController::class, 'reveal'])
            ->name('credentials.reveal')
            ->middleware('permission:laboratory.credentials.reveal');

        Route::get('/{entry:ulid}', [LaboratoryController::class, 'show'])
            ->name('show')
            ->middleware('permission:laboratory.view');
        Route::get('/{entry:ulid}/edit', [LaboratoryController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:laboratory.update');
        Route::put('/{entry:ulid}', [LaboratoryController::class, 'update'])
            ->name('update')
            ->middleware('permission:laboratory.update');

        // Acciones de dominio (STATE-MACHINES.md LaboratoryEntry). El middleware exige
        // laboratory.update como base; el FormRequest valida el permiso específico de la
        // transición (update/close_egress/cancel).
        Route::patch('/{entry:ulid}/status', [LaboratoryController::class, 'changeStatus'])
            ->name('status')
            ->middleware('permission:laboratory.update');
        Route::post('/{entry:ulid}/egress', [LaboratoryController::class, 'closeEgress'])
            ->name('egress')
            ->middleware('permission:laboratory.update');
        Route::patch('/{entry:ulid}/cancel', [LaboratoryController::class, 'cancel'])
            ->name('cancel')
            ->middleware('permission:laboratory.update');
        Route::post('/{entry:ulid}/receipt', [LaboratoryController::class, 'printReceipt'])
            ->name('receipt')
            ->middleware('permission:laboratory.update');
    });
