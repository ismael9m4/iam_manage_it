<?php

use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

// Fase 9-A — Settings (D040): permisos settings.view / settings.update (no creados aquí).
Route::prefix('settings')
    ->as('settings.')
    ->middleware(['web', 'auth', 'module.active:settings'])
    ->group(function () {
        Route::get('/', [SettingController::class, 'index'])
            ->name('index')
            ->middleware('permission:settings.view');
        Route::put('/', [SettingController::class, 'update'])
            ->name('update')
            ->middleware('permission:settings.update');
    });
