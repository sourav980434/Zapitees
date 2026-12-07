<?php

namespace App\Http\Middleware;

use App\Services\Modules\ModuleManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves branded maintenance screen to public visitors when `maintenance_mode` module is ON,
 * while keeping /admin, /livewire, and /up accessible to store managers.
 */
class StorefrontMaintenanceGuard
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->modules->isEnabled('maintenance_mode')) {
            return $next($request);
        }

        if ($request->is('admin', 'admin/*', 'livewire/*', 'up')) {
            return $next($request);
        }

        return response()->view('storefront.maintenance', [
            'headline' => $this->modules->get('maintenance_mode', 'headline', 'Fresh Drops Loading Soon'),
            'message' => $this->modules->get('maintenance_mode', 'message', 'We are updating the Zapitees storefront. Back shortly!'),
        ], 503);
    }
}
