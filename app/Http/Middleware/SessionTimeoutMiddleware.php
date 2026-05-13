<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SessionTimeoutMiddleware
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        $timeoutSeconds = 30 * 60;
        $lastActivity = (int) $request->session()->get('last_activity_at', time());

        if ((time() - $lastActivity) > $timeoutSeconds) {
            $user = $request->user();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->auditService->record('auth', 'logout', $user, $user, metadata: ['reason' => 'inactivity_timeout'], request: $request);

            return redirect()->route('login')->with('status', 'Your session expired because of inactivity.');
        }

        $request->session()->put('last_activity_at', time());

        return $next($request);
    }
}
