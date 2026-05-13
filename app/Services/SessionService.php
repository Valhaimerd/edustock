<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionService
{
    public function track(Request $request): void
    {
        $user = $request->user();

        if (! $user || ! $request->hasSession()) {
            return;
        }

        UserSession::updateOrCreate(
            ['session_id' => $request->session()->getId()],
            [
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'last_activity_at' => now(),
                'impersonated_by' => $request->session()->get('impersonator_id'),
                'metadata_json' => ['route' => $request->route()?->getName()],
            ]
        );
    }

    public function isForcedOut(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        return UserSession::where('session_id', $request->session()->getId())
            ->whereNotNull('force_logged_out_at')
            ->exists();
    }

    public function forceLogout(User $user): int
    {
        $count = UserSession::where('user_id', $user->id)
            ->whereNull('force_logged_out_at')
            ->update(['force_logged_out_at' => now(), 'updated_at' => now()]);

        DB::table('sessions')->where('user_id', $user->id)->delete();

        return $count;
    }
}
