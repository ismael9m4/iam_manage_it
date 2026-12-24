<?php

use App\Http\Controllers\AppointmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('appointments')
    ->as('appointments.')
    ->middleware(['web', 'auth', 'module.active:appointments'])
    ->group(function () {
        Route::get('/', [AppointmentController::class, 'index'])
            ->name('index')
            ->middleware('permission:appointments.view');
        Route::get('/create', [AppointmentController::class, 'create'])
            ->name('create')
            ->middleware('permission:appointments.create');
        Route::post('/', [AppointmentController::class, 'store'])
            ->name('store')
            ->middleware('permission:appointments.create');

        // F9-E: delegación de visibilidad (DR §9). Agenda global + otorgar/revocar.
        Route::get('/grants', [AppointmentController::class, 'grants'])
            ->name('grants')
            ->middleware('permission:appointments.manage');
        Route::post('/grants', [AppointmentController::class, 'grantStore'])
            ->name('grants.store')
            ->middleware('permission:appointments.manage');
        Route::delete('/grants/{grant}', [AppointmentController::class, 'grantDestroy'])
            ->name('grants.destroy')
            ->middleware('permission:appointments.manage');

        Route::patch('/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])
            ->name('reschedule')
            ->middleware('permission:appointments.update');
        Route::patch('/{appointment}/cancel', [AppointmentController::class, 'cancel'])
            ->name('cancel')
            ->middleware('permission:appointments.update');
        Route::patch('/{appointment}/done', [AppointmentController::class, 'done'])
            ->name('done')
            ->middleware('permission:appointments.update');
    });
