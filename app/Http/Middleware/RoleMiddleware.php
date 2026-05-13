<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\AccessLog;
use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! collect($roles)->contains(fn ($role) => $user->hasRole($role))) {
            AccessLog::create([
                'user_id' => $user?->id,
                'route_name' => $request->route()?->getName(),
                'module' => 'roles',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status_code' => 403,
            ]);

            $this->auditService->record('access', 'role_denied', $user, metadata: [
                'roles_required' => $roles,
                'route' => $request->route()?->getName(),
            ], severity: AuditLog::SEVERITY_WARNING, request: $request);

            abort(403);
        }

        return $next($request);
    }
}
