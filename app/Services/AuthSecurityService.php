<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthSecurityService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    public function recordLoginSuccess(User $user, Request $request): void
    {
        $user->forceFill([
            'failed_login_count' => 0,
            'locked_until' => null,
            'captcha_required_until' => null,
            'last_login_at' => now(),
        ])->save();

        LoginLog::create([
            'user_id' => $user->id,
            'email_attempted' => $request->input('login'),
            'status' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'reason' => 'Authenticated successfully.',
        ]);

        $this->auditService->record('auth', 'login_success', $user, $user, metadata: [
            'login' => $request->input('login'),
        ], request: $request);
    }

    public function recordLoginFailure(?User $user, Request $request, string $reason): void
    {
        $failedCount = null;

        if ($user) {
            $failedCount = $user->failed_login_count + 1;
            $updates = ['failed_login_count' => $failedCount];

            if ($failedCount >= 3) {
                $updates['captcha_required_until'] = now()->addMinutes(15);
                $this->notificationService->notifyAdmins(
                    'security',
                    'Repeated failed login attempts',
                    "{$user->email} has {$failedCount} failed login attempts.",
                    ['user_id' => $user->id, 'failed_login_count' => $failedCount]
                );
            }

            if ($failedCount >= 5) {
                $updates['status'] = User::STATUS_LOCKED;
                $updates['locked_until'] = now()->addMinutes(15);
                $this->auditService->record('auth', 'account_locked', null, $user, metadata: [
                    'failed_login_count' => $failedCount,
                ], severity: AuditLog::SEVERITY_WARNING, request: $request);
            }

            $user->forceFill($updates)->save();
        }

        LoginLog::create([
            'user_id' => $user?->id,
            'email_attempted' => $request->input('login'),
            'status' => 'failed',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'reason' => $reason,
        ]);

        $this->auditService->record('auth', 'login_failed', $user, $user, metadata: [
            'login' => $request->input('login'),
            'reason' => $reason,
            'failed_login_count' => $failedCount,
        ], severity: AuditLog::SEVERITY_WARNING, request: $request);
    }

    public function generateCaptcha(Request $request): array
    {
        $left = random_int(2, 9);
        $right = random_int(2, 9);

        $request->session()->put('captcha_answer_hash', Hash::make((string) ($left + $right)));
        $request->session()->put('captcha_question', "{$left} + {$right}");

        return ['question' => "{$left} + {$right}"];
    }

    public function captchaIsValid(Request $request): bool
    {
        $hash = $request->session()->get('captcha_answer_hash');

        return $hash && Hash::check((string) $request->input('captcha_answer'), $hash);
    }

    public function clearCaptcha(Request $request): void
    {
        $request->session()->forget(['captcha_answer_hash', 'captcha_question']);
    }

    public function sendMfaCode(User $user, Request $request): string
    {
        $otp = (string) random_int(100000, 999999);

        $user->forceFill([
            'mfa_code_hash' => Hash::make($otp),
            'mfa_expires_at' => now()->addMinutes(10),
            'mfa_attempt_count' => 0,
        ])->save();

        Mail::raw("Your EduStock verification code is {$otp}. It expires in 10 minutes.", function ($message) use ($user) {
            $message->to($user->email)->subject('EduStock verification code');
        });

        $this->auditService->record('auth', 'mfa_sent', $user, $user, metadata: [
            'expires_at' => $user->mfa_expires_at?->toDateTimeString(),
        ], request: $request);

        return $otp;
    }

    public function verifyMfaCode(User $user, string $code, Request $request): bool
    {
        if (! $user->mfa_code_hash || ! $user->mfa_expires_at || $user->mfa_expires_at->isPast()) {
            $this->recordMfaFailure($user, $request, 'expired_or_missing');

            return false;
        }

        if ($user->mfa_attempt_count >= 5) {
            $this->recordMfaFailure($user, $request, 'attempt_limit');

            return false;
        }

        if (! Hash::check($code, $user->mfa_code_hash)) {
            $this->recordMfaFailure($user, $request, 'invalid_code');

            return false;
        }

        $user->forceFill([
            'mfa_code_hash' => null,
            'mfa_expires_at' => null,
            'mfa_attempt_count' => 0,
        ])->save();

        $this->auditService->record('auth', 'mfa_verified', $user, $user, request: $request);

        return true;
    }

    private function recordMfaFailure(User $user, Request $request, string $reason): void
    {
        $user->forceFill(['mfa_attempt_count' => $user->mfa_attempt_count + 1])->save();

        $this->auditService->record('auth', 'mfa_failed', $user, $user, metadata: [
            'reason' => $reason,
            'attempt_count' => $user->mfa_attempt_count,
        ], severity: AuditLog::SEVERITY_WARNING, request: $request);
    }
}
