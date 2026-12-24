<?php

use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController;
use Illuminate\Support\Facades\Route;

// Fase 8 — Reportes (#32). Exportación CSV/PDF auditada (reports.exported).
Route::prefix('reports')
    ->as('reports.')
    ->middleware(['web', 'auth', 'module.active:reports', 'permission:reports.view'])
    ->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/export', [ReportExportController::class, 'export'])
            ->name('export')
            ->middleware('permission:reports.export');
    });
