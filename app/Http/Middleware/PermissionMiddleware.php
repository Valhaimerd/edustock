<?php

namespace App\Http\Middleware;

use App\Models\AccessLog;
use App\Models\AuditLog;
use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user || ! collect($permissions)->every(fn ($permission) => $user->hasPermission($permission))) {
            AccessLog::create([
                'user_id' => $user?->id,
                'route_name' => $request->route()?->getName(),
                'module' => $permissions[0] ?? null,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status_code' => 403,
            ]);

            $this->auditService->record('access', 'permission_denied', $user, metadata: [
                'permissions_required' => $permissions,
                'route' => $request->route()?->getName(),
            ], severity: AuditLog::SEVERITY_WARNING, request: $request);

            abort(403);
        }

        return $next($request);
    }
}
