<?php

namespace App\Http\Middleware;

use App\Services\SessionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackUserSession
{
    public function __construct(private readonly SessionService $sessionService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $this->sessionService->isForcedOut($request)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Your session was ended by an administrator.');
        }

        $response = $next($request);
        $this->sessionService->track($request);

        return $response;
    }
}
