<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\StrongPassword;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request, AuditService $auditService): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', new StrongPassword()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $auditService->record('auth', 'password_reset_completed', $request->user(), $request->user(), metadata: [
            'source' => 'profile_password_change',
        ], request: $request);

        return back()->with('status', 'password-updated');
    }
}
