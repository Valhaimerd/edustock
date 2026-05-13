<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SensitiveActionService
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    /**
     * @throws ValidationException
     */
    public function confirmCurrentPassword(Request $request, string $action, ?object $auditable = null): void
    {
        $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $actor = $request->user();

        if ($actor instanceof User && Hash::check((string) $request->input('current_password'), $actor->password)) {
            return;
        }

        $this->auditService->record('security', 'sensitive_action_password_failed', $actor, $auditable, metadata: [
            'sensitive_action' => $action,
        ], severity: AuditLog::SEVERITY_WARNING, request: $request);

        throw ValidationException::withMessages([
            'current_password' => 'The current password is incorrect.',
        ]);
    }
}
