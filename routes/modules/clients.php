<?php

use App\Http\Controllers\ClientController;
use Illuminate\Support\Facades\Route;

Route::prefix('clients')
    ->as('clients.')
    ->middleware(['web', 'auth', 'module.active:clients'])
    ->group(function () {
        Route::get('/', [ClientController::class, 'index'])
            ->name('index')
            ->middleware('permission:clients.view');
        Route::get('/create', [ClientController::class, 'create'])
            ->name('create')
            ->middleware('permission:clients.create');
        Route::post('/', [ClientController::class, 'store'])
            ->name('store')
            ->middleware('permission:clients.create');
        Route::get('/{client}', [ClientController::class, 'show'])
            ->name('show')
            ->middleware('permission:clients.view');
        Route::get('/{client}/edit', [ClientController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:clients.update');
        Route::put('/{client}', [ClientController::class, 'update'])
            ->name('update')
            ->middleware('permission:clients.update');
        Route::delete('/{client}', [ClientController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:clients.delete');
        Route::patch('/{client}/restore', [ClientController::class, 'restore'])
            ->name('restore')
            ->middleware('permission:clients.restore');
    });
