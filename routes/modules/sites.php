<?php

use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::prefix('sites')
    ->as('sites.')
    ->middleware(['web', 'auth', 'module.active:sites'])
    ->group(function () {
        Route::get('/', [SiteController::class, 'index'])->name('index')->middleware('permission:sites.view');
        Route::get('create', [SiteController::class, 'create'])->name('create')->middleware('permission:sites.create');
        Route::post('/', [SiteController::class, 'store'])->name('store')->middleware('permission:sites.create');
        Route::get('{site:ulid}', [SiteController::class, 'show'])->name('show')->middleware('permission:sites.view');
        Route::get('{site:ulid}/edit', [SiteController::class, 'edit'])->name('edit')->middleware('permission:sites.update');
        Route::put('{site:ulid}', [SiteController::class, 'update'])->name('update')->middleware('permission:sites.update');
        Route::delete('{site:ulid}', [SiteController::class, 'destroy'])->name('destroy')->middleware('permission:sites.delete');
    });
