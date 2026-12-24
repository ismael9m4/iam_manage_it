<?php

use App\Http\Controllers\OrganizationController;
use Illuminate\Support\Facades\Route;

// POST-F9 #4 — CRUD mínimo de Organizaciones (multiempresa D009/D024).
// Sale del loop genérico para permitir creación/edición/borrado con permisos.
Route::prefix('organizations')
    ->as('organizations.')
    ->middleware(['web', 'auth', 'module.active:organizations'])
    ->group(function () {
        Route::get('/', [OrganizationController::class, 'index'])
            ->name('index')
            ->middleware('permission:organizations.view');
        Route::get('/create', [OrganizationController::class, 'create'])
            ->name('create')
            ->middleware('permission:organizations.create');
        Route::post('/', [OrganizationController::class, 'store'])
            ->name('store')
            ->middleware('permission:organizations.create');
        Route::get('/{organization}/edit', [OrganizationController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:organizations.update');
        Route::put('/{organization}', [OrganizationController::class, 'update'])
            ->name('update')
            ->middleware('permission:organizations.update');
        Route::delete('/{organization}', [OrganizationController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:organizations.delete');
        Route::get('/{organization}', [OrganizationController::class, 'show'])
            ->name('show')
            ->middleware('permission:organizations.view');
    });
