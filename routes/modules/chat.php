<?php

use App\Http\Controllers\ChatIdentityController;
use Illuminate\Support\Facades\Route;

/** Fase 10: administración de identidades del webhook de Google Chat. */
Route::prefix('chat')
    ->as('chat.')
    ->middleware(['web', 'auth', 'module.active:chat'])
    ->group(function () {
        Route::get('/', [ChatIdentityController::class, 'index'])->name('index')->middleware('permission:chat.view');
        Route::get('create', [ChatIdentityController::class, 'create'])->name('create')->middleware('permission:chat.create');
        Route::post('/', [ChatIdentityController::class, 'store'])->name('store')->middleware('permission:chat.create');
        Route::patch('{chat_identity}/toggle', [ChatIdentityController::class, 'toggle'])->name('toggle')->middleware('permission:chat.update');
        Route::delete('{chat_identity}', [ChatIdentityController::class, 'destroy'])->name('destroy')->middleware('permission:chat.delete');
    });
