<?php

use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

// Fase 8 — Notificaciones (#36). Centro personal del usuario autenticado.
Route::prefix('notifications')
    ->as('notifications.')
    ->middleware(['web', 'auth', 'module.active:notifications', 'permission:notifications.view'])
    ->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('markAllRead');
        Route::get('/{notification}', [NotificationController::class, 'show'])->name('show');
    });
