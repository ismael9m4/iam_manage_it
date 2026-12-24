<?php

use App\Http\Controllers\Api\AffiliationController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\Financial\ChargeController;
use App\Http\Controllers\Api\Financial\MovementController;
use App\Http\Controllers\Api\Financial\PaymentController;
use App\Http\Controllers\Api\Financial\RefundController;
use App\Http\Controllers\Api\GoogleChatController;
use App\Http\Controllers\Api\LaboratoryController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ServiceController;
use Illuminate\Support\Facades\Route;

/*
| Fase 8 — API v1 (#38, docs/API.md).
| Autenticación Sanctum; todas las rutas exigen token salvo auth.
| Errores JSON consistentes { message, errors? } (handlers en bootstrap/app.php).
| Rate limiting: auth 5/min; resto 60/min por IP.
 */

Route::prefix('v1')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // Google Chat webhook (Fase 10, D083): sin sesión web, autenticado por
    // bearer firmado por Google (o token de relay), limitado por IP y bloqueable desde módulos.
    Route::post('chat/google-chat', [GoogleChatController::class, 'store'])
        ->middleware(['throttle:30,1', 'module.active:chat']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);

        Route::middleware('throttle:60,1')->group(function () {
            Route::get('me', [AuthController::class, 'me']);

            // Clientes (#38)
            Route::prefix('clients')
                ->middleware(['module.active:clients', 'permission:clients.view'])
                ->group(function () {
                    Route::get('/', [ClientController::class, 'index']);
                    Route::get('{ulid}', [ClientController::class, 'show']);
                    Route::get('{ulid}/statement', [ClientController::class, 'statement'])
                        ->middleware('permission:financial.view');
                    Route::get('{ulid}/summary', [ClientController::class, 'summary'])
                        ->middleware('permission:financial.view');
                });

            // Planes y afiliaciones
            Route::get('plans', [PlanController::class, 'index'])
                ->middleware(['module.active:affiliations', 'permission:affiliations.view']);
            Route::get('affiliations', [AffiliationController::class, 'index'])
                ->middleware(['module.active:affiliations', 'permission:affiliations.view']);
            Route::get('affiliations/{ulid}', [AffiliationController::class, 'show'])
                ->middleware(['module.active:affiliations', 'permission:affiliations.view']);

            // Equipos
            Route::get('equipment', [EquipmentController::class, 'index'])
                ->middleware(['module.active:equipment', 'permission:equipment.view']);
            Route::get('equipment/{ulid}', [EquipmentController::class, 'show'])
                ->middleware(['module.active:equipment', 'permission:equipment.view']);

            // Servicios
            Route::get('services', [ServiceController::class, 'index'])
                ->middleware(['module.active:services', 'permission:services.view']);
            Route::get('services/{ulid}', [ServiceController::class, 'show'])
                ->middleware(['module.active:services', 'permission:services.view']);

            // Laboratorio
            Route::get('laboratory', [LaboratoryController::class, 'index'])
                ->middleware(['module.active:laboratory', 'permission:laboratory.view']);
            Route::get('laboratory/{ulid}', [LaboratoryController::class, 'show'])
                ->middleware(['module.active:laboratory', 'permission:laboratory.view']);

            // Presupuestos
            Route::get('budgets', [BudgetController::class, 'index'])
                ->middleware(['module.active:budgets', 'permission:budgets.view']);
            Route::get('budgets/{ulid}', [BudgetController::class, 'show'])
                ->middleware(['module.active:budgets', 'permission:budgets.view']);

            // Finanzas: movimientos + escrituras idempotentes (D013)
            Route::get('financial/movements', [MovementController::class, 'index'])
                ->middleware(['module.active:financial', 'permission:financial.view']);
            Route::post('financial/charges', [ChargeController::class, 'store'])
                ->middleware(['module.active:financial', 'permission:financial.charges.create']);
            Route::post('financial/payments', [PaymentController::class, 'store'])
                ->middleware(['module.active:financial', 'permission:financial.payments.create']);
            Route::post('financial/refunds', [RefundController::class, 'store'])
                ->middleware(['module.active:financial', 'permission:financial.refunds.create']);

            // Reportes (solo financiero expuesto vía API por ahora)
            Route::get('reports/financial', [ReportController::class, 'financial'])
                ->middleware(['module.active:reports', 'permission:reports.view']);

            // Notificaciones propias (#36)
            Route::get('notifications', [NotificationController::class, 'index']);
            Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
            Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
        });
    });
});
