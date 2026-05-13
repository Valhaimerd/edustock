<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceModeMiddleware
{
    public function __construct(private readonly SettingsService $settingsService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->settingsService->maintenanceEnabled()) {
            return $next($request);
        }

        $user = $request->user();
        if ($user?->hasRole(Role::ADMIN)) {
            return $next($request);
        }

        return response()->view('maintenance', [
            'message' => $this->settingsService->string('maintenance', 'message', 'EduStock is temporarily unavailable for scheduled maintenance.'),
            'endsAt' => $this->settingsService->string('maintenance', 'ends_at', ''),
        ], 503);
    }
}
