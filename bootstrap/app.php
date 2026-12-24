<?php

use App\Http\Middleware\AuditLogMiddleware;
use App\Http\Middleware\HasPermission;
use App\Http\Middleware\ModuleActive;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            require __DIR__.'/../routes/health.php';
            require __DIR__.'/../routes/modules/index.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'module.active' => ModuleActive::class,
            'permission' => HasPermission::class,
            'audit.log' => AuditLogMiddleware::class,
        ]);

        $middleware->web(append: [
            AuditLogMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Fase 8 — API v1: respuestas JSON consistentes para todo request bajo /api/* (docs/API.md).
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Envelope JSON único (sin stack traces) para /api/*: un solo render determinista.
        // 401 (AuthenticationException), 404 (ModelNotFound → "Recurso no encontrado."),
        // 422 (ValidationException con errors), status propio de HttpExceptionInterface, resto 500.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                // Web: dejar que el handler por defecto renderice HTML.
                return null;
            }

            $status = 500;
            $message = $e->getMessage();
            $errors = null;

            if ($e instanceof ModelNotFoundException) {
                $status = 404;
                $message = 'Recurso no encontrado.';
            } elseif ($e instanceof AuthenticationException) {
                $status = 401;
                $message = 'No autenticado.';
            } elseif ($e instanceof AuthorizationException) {
                $status = 403;
                $message = $e->getMessage() !== '' ? $e->getMessage() : 'Acceso denegado.';
            } elseif ($e instanceof ValidationException) {
                $status = 422;
                $errors = $e->errors();
            } elseif ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();

                if ($status === 404) {
                    $message = 'Recurso no encontrado.';
                } elseif ($e->getMessage() === '') {
                    $message = $e->getStatusMessage();
                }
            }

            // 500 genérico: nunca exponer el mensaje interno (SQL, rutas, clases) fuera de debug.
            if ($status >= 500 && ! config('app.debug')) {
                $message = 'Error interno del servidor.';
            }

            $payload = ['message' => $message];

            if ($errors !== null) {
                $payload['errors'] = $errors;
            }

            return response()->json($payload, $status);
        });
    })->create();
