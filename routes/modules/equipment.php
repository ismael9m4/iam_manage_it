<?php

use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentQrDownloadController;
use Illuminate\Support\Facades\Route;

Route::prefix('equipment')
    ->as('equipment.')
    ->middleware(['web', 'auth', 'module.active:equipment'])
    ->group(function () {
        // URLs públicas y binding por ULID (D017): nunca exponer PK secuencial.
        Route::get('/', [EquipmentController::class, 'index'])
            ->name('index')
            ->middleware('permission:equipment.view');
        Route::get('/create', [EquipmentController::class, 'create'])
            ->name('create')
            ->middleware('permission:equipment.create');
        Route::post('/', [EquipmentController::class, 'store'])
            ->name('store')
            ->middleware('permission:equipment.create');

        // F9-F: Red (jerarquía padre->hijo). /tree ANTES de {equipment:ulid} para no colisionar.
        Route::get('/tree', [EquipmentController::class, 'tree'])
            ->name('tree')
            ->middleware('permission:equipment.view');
        Route::post('/{equipment:ulid}/parent', [EquipmentController::class, 'assignParent'])
            ->name('parent.set')
            ->middleware('permission:equipment.update');
        Route::delete('/{equipment:ulid}/parent', [EquipmentController::class, 'removeParent'])
            ->name('parent.remove')
            ->middleware('permission:equipment.update');

        Route::get('/{equipment:ulid}', [EquipmentController::class, 'show'])
            ->name('show')
            ->middleware('permission:equipment.view');
        Route::get('/{equipment:ulid}/edit', [EquipmentController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:equipment.update');
        Route::put('/{equipment:ulid}', [EquipmentController::class, 'update'])
            ->name('update')
            ->middleware('permission:equipment.update');

        // Descarga del QR (POST-F9 QR): LECTURA del QR ya visible, no rota ni crea otro.
        // Misma autorización que `show` porque expone el mismo dato, no la mutación.
        Route::get('/{equipment:ulid}/qr/download', EquipmentQrDownloadController::class)
            ->name('qr.download')
            ->middleware('permission:equipment.view');

        // Acciones de dominio (estados/ubicación/propietario/QR) con autorización dedicada.
        Route::patch('/{equipment:ulid}/status', [EquipmentController::class, 'changeStatus'])
            ->name('status')
            ->middleware('permission:equipment.update');
        Route::patch('/{equipment:ulid}/location', [EquipmentController::class, 'changeLocation'])
            ->name('location')
            ->middleware('permission:equipment.update');
        Route::patch('/{equipment:ulid}/owner', [EquipmentController::class, 'transferOwnership'])
            ->name('owner')
            ->middleware('permission:equipment.update');
        Route::post('/{equipment:ulid}/qr/rotate', [EquipmentController::class, 'rotateQr'])
            ->name('qr.rotate')
            ->middleware('permission:equipment.update');

        Route::delete('/{equipment:ulid}', [EquipmentController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:equipment.delete');
        Route::post('/{equipment:ulid}/restore', [EquipmentController::class, 'restore'])
            ->name('restore')
            ->middleware('permission:equipment.update')
            ->withTrashed();
    });
