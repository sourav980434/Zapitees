<?php

namespace App\Http\Middleware;

use App\Services\Modules\ModuleManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks routes belonging to disabled configurable modules with a clean 404 or JSON response.
 */
class EnsureModuleEnabled
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        if (! $this->modules->isEnabled($moduleKey)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'This feature is currently disabled.',
                    'module' => $moduleKey,
                ], 404);
            }

            abort(404);
        }

        return $next($request);
    }
}
