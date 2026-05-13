<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ImpersonationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user, ImpersonationService $impersonationService): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('users.impersonate'), 403);

        if (! $impersonationService->start($request->user(), $user, $request)) {
            return back()->withErrors(['impersonation' => 'This user cannot be impersonated.']);
        }

        return redirect()->route('dashboard')->with('status', 'You are now impersonating '.$user->name.'.');
    }

    public function stop(Request $request, ImpersonationService $impersonationService): RedirectResponse
    {
        $impersonationService->stop($request);

        return redirect()->route('admin.users.index')->with('status', 'Impersonation stopped.');
    }
}
