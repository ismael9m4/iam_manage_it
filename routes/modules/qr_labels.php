<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\LabelGenerationController;
use App\Http\Controllers\LabelTemplateController;
use App\Http\Controllers\SurveyCertificateController;
use Illuminate\Support\Facades\Route;

/**
 * Fase 7 — QR / Labels / Documents: generación de etiquetas (#52–#56, #65).
 * Módulo dedicado con binding por ULID (D017). Permisos qr_labels.view/create/update.
 */
Route::prefix('qr_labels')
    ->as('qr_labels.')
    ->middleware(['web', 'auth', 'module.active:qr_labels'])
    ->group(function () {
        Route::get('/', [LabelGenerationController::class, 'index'])
            ->name('index')
            ->middleware('permission:qr_labels.view');

        Route::get('/create', [LabelGenerationController::class, 'create'])
            ->name('create')
            ->middleware('permission:qr_labels.create');

        Route::post('/', [LabelGenerationController::class, 'store'])
            ->name('store')
            ->middleware('permission:qr_labels.create');

        Route::get('/certificate', [SurveyCertificateController::class, 'form'])
            ->name('certificate.form')
            ->middleware('permission:qr_labels.create');

        Route::post('/certificate', [SurveyCertificateController::class, 'generate'])
            ->name('certificate.generate')
            ->middleware('permission:qr_labels.create');

        Route::resource('templates', LabelTemplateController::class)
            ->except(['show', 'destroy'])
            ->parameters(['templates' => 'template:ulid']);

        Route::get('/{generation:ulid}', [LabelGenerationController::class, 'show'])
            ->name('show')
            ->middleware('permission:qr_labels.view');

        Route::get('/{generation:ulid}/download/{format}', [LabelGenerationController::class, 'download'])
            ->name('download')
            ->middleware('permission:qr_labels.view');
    });

// Adjuntos (D026): subida/descarga/borrado con AttachmentPolicy sobre el registro padre.
// Ruta incluida en el grupo web del módulo del que cuelgan vía formularios (apunta a back()).
Route::prefix('attachments')
    ->as('attachments.')
    ->middleware(['web', 'auth'])
    ->group(function () {
        Route::post('/', [AttachmentController::class, 'store'])->name('store');
        Route::get('/{attachment}/download', [AttachmentController::class, 'download'])->name('download');
        Route::delete('/{attachment}', [AttachmentController::class, 'destroy'])->name('destroy');
    });
