<?php

use App\Http\Controllers\AffiliationController;
use App\Http\Controllers\EquipmentTypeController;
use App\Http\Controllers\PlanController;
use Illuminate\Support\Facades\Route;

Route::prefix('affiliations')
    ->as('affiliations.')
    ->middleware(['web', 'auth', 'module.active:affiliations'])
    ->group(function () {
        Route::get('/', [AffiliationController::class, 'index'])
            ->name('index')
            ->middleware('permission:affiliations.view');

        Route::get('/plans', [PlanController::class, 'index'])
            ->name('plans.index')
            ->middleware('permission:affiliations.view');
        Route::get('/plans/create', [PlanController::class, 'create'])
            ->name('plans.create')
            ->middleware('permission:affiliations.create');
        Route::post('/plans', [PlanController::class, 'store'])
            ->name('plans.store')
            ->middleware('permission:affiliations.create');
        Route::get('/plans/{plan}', [PlanController::class, 'show'])
            ->name('plans.show')
            ->middleware('permission:affiliations.view');
        Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])
            ->name('plans.edit')
            ->middleware('permission:affiliations.update');
        Route::put('/plans/{plan}', [PlanController::class, 'update'])
            ->name('plans.update')
            ->middleware('permission:affiliations.update');
        Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])
            ->name('plans.destroy')
            ->middleware('permission:affiliations.delete');

        Route::get('/equipment-types', [EquipmentTypeController::class, 'index'])
            ->name('equipment-types.index')
            ->middleware('permission:affiliations.view');
        Route::get('/equipment-types/create', [EquipmentTypeController::class, 'create'])
            ->name('equipment-types.create')
            ->middleware('permission:affiliations.create');
        Route::post('/equipment-types', [EquipmentTypeController::class, 'store'])
            ->name('equipment-types.store')
            ->middleware('permission:affiliations.create');
        Route::get('/equipment-types/{equipment_type}/edit', [EquipmentTypeController::class, 'edit'])
            ->name('equipment-types.edit')
            ->middleware('permission:affiliations.update');
        Route::put('/equipment-types/{equipment_type}', [EquipmentTypeController::class, 'update'])
            ->name('equipment-types.update')
            ->middleware('permission:affiliations.update');
        Route::delete('/equipment-types/{equipment_type}', [EquipmentTypeController::class, 'destroy'])
            ->name('equipment-types.destroy')
            ->middleware('permission:affiliations.delete');

        Route::get('/create', [AffiliationController::class, 'create'])
            ->name('create')
            ->middleware('permission:affiliations.create');
        Route::post('/', [AffiliationController::class, 'store'])
            ->name('store')
            ->middleware('permission:affiliations.create');
        Route::get('/{affiliation}/edit', [AffiliationController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:affiliations.update');
        Route::put('/{affiliation}', [AffiliationController::class, 'update'])
            ->name('update')
            ->middleware('permission:affiliations.update');
        Route::delete('/{affiliation}', [AffiliationController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:affiliations.delete');
        Route::get('/{affiliation}', [AffiliationController::class, 'show'])
            ->name('show')
            ->middleware('permission:affiliations.view');
        Route::patch('/{affiliation}/status', [AffiliationController::class, 'changeStatus'])
            ->name('status')
            ->middleware('permission:affiliations.update');
    });
