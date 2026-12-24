<?php

use App\Http\Controllers\TechnicalCaseController;
use Illuminate\Support\Facades\Route;

Route::prefix('cases')
    ->as('cases.')
    ->middleware(['web', 'auth', 'module.active:cases'])
    ->group(function () {
        Route::get('/', [TechnicalCaseController::class, 'index'])->name('index')->middleware('permission:cases.view');
        Route::get('create', [TechnicalCaseController::class, 'create'])->name('create')->middleware('permission:cases.create');
        Route::post('/', [TechnicalCaseController::class, 'store'])->name('store')->middleware('permission:cases.create');
        Route::get('{case:ulid}', [TechnicalCaseController::class, 'show'])->name('show')->middleware('permission:cases.view');
        Route::post('{case:ulid}/tickets', [TechnicalCaseController::class, 'linkTicket'])->name('tickets.store')->middleware('permission:cases.update');
        Route::post('{case:ulid}/close', [TechnicalCaseController::class, 'close'])->name('close')->middleware('permission:cases.close');
    });
