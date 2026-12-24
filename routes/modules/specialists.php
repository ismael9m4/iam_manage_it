<?php

use App\Http\Controllers\SpecialistController;
use Illuminate\Support\Facades\Route;

Route::prefix('specialists')
    ->as('specialists.')
    ->middleware(['web', 'auth', 'module.active:specialists'])
    ->group(function () {
        Route::get('/', [SpecialistController::class, 'index'])
            ->name('index')
            ->middleware('permission:specialists.view');
        Route::get('/create', [SpecialistController::class, 'create'])
            ->name('create')
            ->middleware('permission:specialists.create');
        Route::post('/', [SpecialistController::class, 'store'])
            ->name('store')
            ->middleware('permission:specialists.create');

        Route::get('/{specialist:ulid}', [SpecialistController::class, 'show'])
            ->name('show')
            ->middleware('permission:specialists.view');
        Route::get('/{specialist:ulid}/edit', [SpecialistController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:specialists.update');
        Route::put('/{specialist:ulid}', [SpecialistController::class, 'update'])
            ->name('update')
            ->middleware('permission:specialists.update');
    });
