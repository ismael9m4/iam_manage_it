<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuditLogMiddleware
{
    private array $sensitiveFields = [
        'password', 'password_confirmation', 'current_password',
        'secret', 'token', 'app_key', 'api_key', 'private_key',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->user() && $request->isMethod('POST') && $request->route()?->getName()) {
            AuditLog::create([
                'user_id' => $request->user()->id,
                'actor_type' => 'user',
                'action' => strtolower($request->method()).'_'.$request->route()->getName(),
                'module' => $this->extractModule($request->route()->getName()),
                'ip' => $request->ip(),
                'user_agent' => Str::limit($request->userAgent(), 500),
            ]);
        }

        return $response;
    }

    protected function extractModule(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }
        $parts = explode('.', $routeName);

        return $parts[0] ?? null;
    }
}
