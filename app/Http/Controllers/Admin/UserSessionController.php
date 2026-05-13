<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SensitiveActionService;
use App\Services\SessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserSessionController extends Controller
{
    public function index(User $user): View
    {
        $sessions = $user->userSessions()->latest('last_activity_at')->paginate(15);

        return view('admin.users.sessions', compact('user', 'sessions'));
    }

    public function forceLogout(Request $request, User $user, SessionService $sessionService, AuditService $auditService, SensitiveActionService $sensitiveActionService): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('users.force_logout'), 403);

        $sensitiveActionService->confirmCurrentPassword($request, 'force_logout', $user);
        $count = $sessionService->forceLogout($user);
        $auditService->record('auth', 'force_logout', $request->user(), $user, metadata: ['sessions_marked' => $count], request: $request);

        return back()->with('status', 'User sessions were marked for logout.');
    }
}
