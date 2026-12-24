<?php

namespace App\Http\Middleware;

use App\Models\Module;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ModuleActive
{
    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        $module = Module::where('key', $moduleKey)->first();

        if (! $module || ! $module->enabled) {
            abort(403, "Module '{$moduleKey}' is not active.");
        }

        return $next($request);
    }
}
