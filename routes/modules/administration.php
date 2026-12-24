<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Fase 9-A — Administration (D037/D038/D041): usuarios, módulos y hub.
// Perfilado con permisos administración específicos por sección.
Route::prefix('administration')
    ->as('administration.')
    ->middleware(['web', 'auth', 'module.active:administration'])
    ->group(function () {
        Route::get('/', [AdministrationController::class, 'index'])
            ->name('index')
            ->middleware('permission:administration.view');

        Route::get('/modules', [AdministrationController::class, 'modules'])
            ->name('modules')
            ->middleware('permission:administration.modules.update');
        Route::patch('/modules/{module}', [AdministrationController::class, 'toggleModule'])
            ->name('modules.toggle')
            ->middleware('permission:administration.modules.update');

        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index')
            ->middleware('permission:administration.users.view');
        Route::get('/users/create', [UserController::class, 'create'])
            ->name('users.create')
            ->middleware('permission:administration.users.create');
        Route::post('/users', [UserController::class, 'store'])
            ->name('users.store')
            ->middleware('permission:administration.users.create');
        Route::get('/users/{user}', [UserController::class, 'show'])
            ->name('users.show')
            ->middleware('permission:administration.users.view');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])
            ->name('users.edit')
            ->middleware('permission:administration.users.update');
        Route::put('/users/{user}', [UserController::class, 'update'])
            ->name('users.update')
            ->middleware('permission:administration.users.update');
        Route::patch('/users/{user}/active', [UserController::class, 'toggleActive'])
            ->name('users.toggle-active')
            ->middleware('permission:administration.users.update');
        Route::post('/users/{user}/send-password-reset', [UserController::class, 'sendPasswordResetLink'])
            ->name('users.send-password-reset')
            ->middleware('permission:administration.users.update');
    });
