<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MfaVerifyRequest;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MfaController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->user()?->requiresMfa() || $request->session()->get('mfa_verified')) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        return view('auth.mfa-verify');
    }

    public function verify(MfaVerifyRequest $request, AuthSecurityService $security): RedirectResponse
    {
        if (! $security->verifyMfaCode($request->user(), $request->string('code')->toString(), $request)) {
            return back()->withErrors(['code' => 'The verification code is invalid or expired.']);
        }

        $request->session()->put('mfa_verified', true);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function resend(Request $request, AuthSecurityService $security): RedirectResponse
    {
        $security->sendMfaCode($request->user(), $request);

        return back()->with('status', 'A new verification code was sent.');
    }
}
