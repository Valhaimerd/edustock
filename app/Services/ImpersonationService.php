<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationService
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function start(User $admin, User $target, Request $request): bool
    {
        if ($admin->id === $target->id || ! $admin->hasRole(Role::ADMIN) || ! $target->isActiveForLogin()) {
            return false;
        }

        $request->session()->put('impersonator_id', $admin->id);
        $request->session()->put('impersonator_name', $admin->name);
        Auth::login($target);
        $request->session()->regenerate();

        $this->auditService->record('auth', 'impersonation_started', $admin, $target, metadata: [
            'target_user_id' => $target->id,
        ], request: $request);

        return true;
    }

    public function stop(Request $request): bool
    {
        $current = $request->user();
        $adminId = $request->session()->pull('impersonator_id');
        $request->session()->forget('impersonator_name');

        if (! $adminId || ! $admin = User::find($adminId)) {
            return false;
        }

        Auth::login($admin);
        $request->session()->regenerate();

        $this->auditService->record('auth', 'impersonation_stopped', $admin, $current, metadata: [
            'target_user_id' => $current?->id,
        ], request: $request);

        return true;
    }
}
