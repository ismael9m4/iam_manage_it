<?php

use App\Http\Controllers\GuaranteeController;
use Illuminate\Support\Facades\Route;

/**
 * Fase 7 — Garantías de servicios (#54–#58).
 * Módulo dedicado con binding por ULID (D017). Permisos guarantees.view/create/annul.
 * La creación se origina SIEMPRE en un servicio FINALIZADO (§GuaranteeService.create).
 */
Route::prefix('guarantees')
    ->as('guarantees.')
    ->middleware(['web', 'auth', 'module.active:guarantees'])
    ->group(function () {
        Route::get('/', [GuaranteeController::class, 'index'])
            ->name('index')
            ->middleware('permission:guarantees.view');

        Route::get('/{guarantee:ulid}', [GuaranteeController::class, 'show'])
            ->name('show')
            ->middleware('permission:guarantees.view');

        // Otorgar garantía a un servicio finalizado (permisos guarantees.create).
        Route::middleware('permission:guarantees.create')->group(function () {
            Route::get('/create', function () {
                return redirect()->route('guarantees.index');
            })->name('create_redirect');

            Route::post('/services/{service:ulid}', [GuaranteeController::class, 'store'])
                ->name('services.store');
        });

        // Anular garantía vigente (permisos guarantees.annul, #57).
        Route::post('/{guarantee:ulid}/annul', [GuaranteeController::class, 'annul'])
            ->name('annul')
            ->middleware('permission:guarantees.annul');
    });
