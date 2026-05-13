<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditService;
use App\Services\AuthSecurityService;
use App\Services\SessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login', [
            'captchaQuestion' => session('captcha_question'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, AuthSecurityService $security, SessionService $sessionService): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();
        $request->session()->put('last_activity_at', time());
        $request->session()->forget('mfa_verified');
        $sessionService->track($request);

        if ($request->user()->requiresMfa()) {
            $security->sendMfaCode($request->user(), $request);

            return redirect()->route('mfa.verify')->with('status', 'A verification code was sent to your email address.');
        }

        $request->session()->put('mfa_verified', true);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request, AuditService $auditService): RedirectResponse
    {
        $user = $request->user();
        $auditService->record('auth', 'logout', $user, $user, request: $request);

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
