<?php

use App\Http\Controllers\ChargeController;
use App\Http\Controllers\CreditDebitController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\RefundController;
use Illuminate\Support\Facades\Route;

Route::prefix('financial')
    ->as('financial.')
    ->middleware(['web', 'auth', 'module.active:financial'])
    ->group(function () {
        // Cuenta corriente / saldo / panel financiero.
        Route::get('/', [FinanceController::class, 'index'])
            ->name('index')
            ->middleware('permission:financial.view');
        Route::get('/clients/{client}/statement', [FinanceController::class, 'statement'])
            ->name('statement')
            ->middleware('permission:financial.view');

        // Cargos.
        Route::get('/charges', [ChargeController::class, 'index'])
            ->name('charges.index')
            ->middleware('permission:financial.charges.view');
        Route::get('/charges/create', [ChargeController::class, 'create'])
            ->name('charges.create')
            ->middleware('permission:financial.charges.create');
        Route::post('/charges', [ChargeController::class, 'store'])
            ->name('charges.store')
            ->middleware('permission:financial.charges.create');

        // Pagos.
        Route::get('/payments', [PaymentController::class, 'index'])
            ->name('payments.index')
            ->middleware('permission:financial.payments.view');
        Route::get('/payments/create', [PaymentController::class, 'create'])
            ->name('payments.create')
            ->middleware('permission:financial.payments.create');
        Route::post('/payments', [PaymentController::class, 'store'])
            ->name('payments.store')
            ->middleware('permission:financial.payments.create');
        Route::post('/allocations', [PaymentController::class, 'allocate'])
            ->name('allocations.store')
            ->middleware('permission:financial.payments.allocate');

        // Créditos.
        Route::get('/credits/create', [CreditDebitController::class, 'createCredit'])
            ->name('credits.create')
            ->middleware('permission:financial.credits.create');
        Route::post('/credits', [CreditDebitController::class, 'storeCredit'])
            ->name('credits.store')
            ->middleware('permission:financial.credits.create');

        // Débitos.
        Route::get('/debits/create', [CreditDebitController::class, 'createDebit'])
            ->name('debits.create')
            ->middleware('permission:financial.debits.create');
        Route::post('/debits', [CreditDebitController::class, 'storeDebit'])
            ->name('debits.store')
            ->middleware('permission:financial.debits.create');

        // Reintegros.
        Route::get('/refunds', [RefundController::class, 'index'])
            ->name('refunds.index')
            ->middleware('permission:financial.refunds.view');
        Route::get('/refunds/create', [RefundController::class, 'create'])
            ->name('refunds.create')
            ->middleware('permission:financial.refunds.create');
        Route::post('/refunds', [RefundController::class, 'store'])
            ->name('refunds.store')
            ->middleware('permission:financial.refunds.create');
        Route::post('/refunds/{refund}/approve', [RefundController::class, 'approve'])
            ->name('refunds.approve')
            ->middleware('permission:financial.refunds.approve');
        Route::post('/refunds/{refund}/reject', [RefundController::class, 'reject'])
            ->name('refunds.reject')
            ->middleware('permission:financial.refunds.reject');
        Route::post('/refunds/{refund}/cancel', [RefundController::class, 'cancel'])
            ->name('refunds.cancel')
            ->middleware('permission:financial.refunds.cancel');
        Route::post('/refunds/{refund}/execute', [RefundController::class, 'execute'])
            ->name('refunds.execute')
            ->middleware('permission:financial.refunds.execute');

        // Métodos de pago.
        Route::get('/payment-methods', [PaymentMethodController::class, 'index'])
            ->name('payment-methods.index')
            ->middleware('permission:financial.payments.view');
        Route::get('/payment-methods/create', [PaymentMethodController::class, 'create'])
            ->name('payment-methods.create')
            ->middleware('permission:financial.payment_methods.manage');
        Route::post('/payment-methods', [PaymentMethodController::class, 'store'])
            ->name('payment-methods.store')
            ->middleware('permission:financial.payment_methods.manage');
        Route::delete('/payment-methods/{method}', [PaymentMethodController::class, 'destroy'])
            ->name('payment-methods.destroy')
            ->middleware('permission:financial.payment_methods.manage');
    });
