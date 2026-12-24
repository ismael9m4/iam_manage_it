<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Autenticación de la API v1 (#38, D029) con Sanctum.
 * - login: credenciales + rate limit 5/min (throttle en ruta), emite token con
 *   abilities="*" y audita api.login.
 * - logout: revoca el token vigente y audita api.logout.
 * - me: perfil del usuario autenticado (UserResource).
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Login stateless: validar credenciales contra el provider sin tocar la
        // sesión web (evita que Sanctum autentique peticiones usando el session
        // guard tras revocar el token Bearer).
        $provider = Auth::createUserProvider(config('auth.defaults.provider', 'users'));
        $user = $provider?->retrieveByCredentials($credentials);

        if ($user === null || ! $provider->validateCredentials($user, $credentials)) {
            AuditLogger::log(
                action: 'api.login.failed',
                module: 'api',
                valuesAfter: ['email' => $credentials['email']],
                request: $request,
            );

            return response()->json(['message' => 'Credenciales inválidas.'], 401);
        }

        /** @var User $user */
        $token = $user->createToken('api-v1', ['*'])->plainTextToken;

        AuditLogger::log(
            action: 'api.login',
            module: 'api',
            subject: $user,
            request: $request,
        );

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => new UserResource($user),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        // Revocar el token presentado (Bearer). En SPA/transient (sin bearer)
        // no hay nada que revocar en esta llamada.
        $plainTextToken = $request->bearerToken();

        if ($plainTextToken !== null) {
            PersonalAccessToken::findToken($plainTextToken)?->delete();
        }

        AuditLogger::log(
            action: 'api.logout',
            module: 'api',
            subject: $user,
            request: $request,
        );

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => new UserResource($request->user())]);
    }
}
