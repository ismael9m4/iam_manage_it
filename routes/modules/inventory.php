<?php

use App\Http\Controllers\InventoryController;
use Illuminate\Support\Facades\Route;

/** Fase 10: inventario operativo (detecciones, responsables, dependencias, baseline). */
Route::middleware(['web', 'auth'])->group(function () {
    Route::prefix('inventory')
        ->as('inventory.')
        ->middleware(['module.active:inventory'])
        ->group(function () {
            Route::get('/', [InventoryController::class, 'index'])->name('index')->middleware('permission:inventory.view');
            Route::get('detections', [InventoryController::class, 'detections'])->name('detections')->middleware('permission:inventory.view');
            Route::post('detections', [InventoryController::class, 'storeDetection'])->name('detections.store')->middleware('permission:inventory.create');
            Route::patch('detections/{detection}/identify', [InventoryController::class, 'identify'])->name('detections.identify')->middleware('permission:inventory.update');

            Route::get('dependencies', [InventoryController::class, 'dependencies'])->name('dependencies')->middleware('permission:inventory.view');
            Route::post('dependencies', [InventoryController::class, 'storeDependency'])->name('dependencies.store')->middleware('permission:inventory.update');
            Route::delete('dependencies/{dependency}', [InventoryController::class, 'deleteDependency'])->name('dependencies.destroy')->middleware('permission:inventory.update');

            Route::get('baselines', [InventoryController::class, 'baselines'])->name('baselines')->middleware('permission:inventory.view');
            Route::post('baselines', [InventoryController::class, 'storeBaseline'])->name('baselines.store')->middleware('permission:inventory.create');
        });

    // Responsables de activos: misma identidad permanente del equipo (ULID).
    Route::post('equipment/{equipment:ulid}/responsible', [InventoryController::class, 'assignResponsible'])
        ->name('equipment.responsible.assign')
        ->middleware(['module.active:inventory', 'permission:inventory.update']);
    Route::patch('equipment/{equipment:ulid}/site', [InventoryController::class, 'assignSite'])
        ->name('equipment.site.update')
        ->middleware(['module.active:inventory', 'permission:inventory.update']);
    Route::delete('equipment/{equipment:ulid}/responsible', [InventoryController::class, 'unassignResponsible'])
        ->name('equipment.responsible.destroy')
        ->middleware(['module.active:inventory', 'permission:inventory.update']);
});
