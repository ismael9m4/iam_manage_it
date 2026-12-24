<?php

use App\Http\Controllers\ChangeController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

/** Fase 10: mesa de ayuda (tickets), solicitudes y cambios. */
Route::prefix('tickets')
    ->as('tickets.')
    ->middleware(['web', 'auth', 'module.active:tickets'])
    ->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('index')->middleware('permission:tickets.view');
        Route::get('create', [TicketController::class, 'create'])->name('create')->middleware('permission:tickets.create');
        Route::post('/', [TicketController::class, 'store'])->name('store')->middleware('permission:tickets.create');

        Route::get('{ticket:ulid}', [TicketController::class, 'show'])->name('show')->middleware('permission:tickets.view');
        Route::get('{ticket:ulid}/edit', [TicketController::class, 'edit'])->name('edit')->middleware('permission:tickets.update');
        Route::put('{ticket:ulid}', [TicketController::class, 'update'])->name('update')->middleware('permission:tickets.update');
        Route::post('{ticket:ulid}/assign', [TicketController::class, 'assign'])->name('assign')->middleware('permission:tickets.assign');
        // Igual que en decide: ChangeTicketStatusRequest elige el permiso exacto
        // según la transición (update/assign/close/cancel).
        Route::patch('{ticket:ulid}/status', [TicketController::class, 'status'])->name('status');
        // Ticket -> orden de mantenimiento (Service existente). Permisos en el FormRequest.
        Route::post('{ticket:ulid}/service', [TicketController::class, 'convertToService'])->name('service.store')
            ->middleware(['permission:tickets.update', 'module.active:services']);
        Route::post('{ticket:ulid}/comments', [TicketController::class, 'comment'])->name('comments.store')->middleware('permission:tickets.update');
    });

Route::prefix('requests')
    ->as('requests.')
    ->middleware(['web', 'auth', 'module.active:requests'])
    ->group(function () {
        Route::get('/', [ServiceRequestController::class, 'index'])->name('index')->middleware('permission:requests.view');
        Route::get('create', [ServiceRequestController::class, 'create'])->name('create')->middleware('permission:requests.create');
        Route::post('/', [ServiceRequestController::class, 'store'])->name('store')->middleware('permission:requests.create');
        Route::get('{service_request:ulid}', [ServiceRequestController::class, 'show'])->name('show')->middleware('permission:requests.view');
        // La decisión approve/reject se autoriza en DecideRequestRequest; un middleware
        // fijo a `approve` bloquearía a quien sólo tiene `requests.reject`.
        Route::patch('{service_request:ulid}/decide', [ServiceRequestController::class, 'decide'])->name('decide');
        Route::post('{service_request:ulid}/implement', [ServiceRequestController::class, 'implement'])->name('implement')->middleware('permission:requests.update');
    });

Route::prefix('changes')
    ->as('changes.')
    ->middleware(['web', 'auth', 'module.active:changes'])
    ->group(function () {
        Route::get('/', [ChangeController::class, 'index'])->name('index')->middleware('permission:changes.view');
        Route::get('create', [ChangeController::class, 'create'])->name('create')->middleware('permission:changes.create');
        Route::post('/', [ChangeController::class, 'store'])->name('store')->middleware('permission:changes.create');
        Route::get('{change:ulid}', [ChangeController::class, 'show'])->name('show')->middleware('permission:changes.view');
        // Igual que en solicitudes: el FormRequest decide entre approve y reject.
        Route::patch('{change:ulid}/decide', [ChangeController::class, 'decide'])->name('decide');
        Route::post('{change:ulid}/implement', [ChangeController::class, 'implement'])->name('implement')->middleware('permission:changes.implement');
    });
