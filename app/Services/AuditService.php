<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\AuditLog;
use App\Models\ErrorLog;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class AuditService
{
    private const SECRET_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'api_key',
        'api_token',
        'secret',
        'reset_link',
        'mfa_code',
        'mfa_code_hash',
        'otp',
        'authorization',
        'captcha_answer',
        'captcha_answer_hash',
        'remember_token',
    ];

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        string $module,
        string $action,
        ?User $user = null,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null,
        string $severity = AuditLog::SEVERITY_INFO,
        ?Request $request = null,
        ?string $description = null,
    ): AuditLog {
        $request ??= request();

        return AuditLog::create([
            'user_id' => $user?->id,
            'module' => $module,
            'action' => $action,
            'description' => $description,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values_json' => $this->redact($oldValues),
            'new_values_json' => $this->redact($newValues),
            'metadata_json' => $this->redact($metadata),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'severity' => $severity,
        ]);
    }

    public function logAuthentication(string $action, ?User $user, ?Request $request, ?string $description = null, ?array $metadata = null, string $severity = AuditLog::SEVERITY_INFO): AuditLog
    {
        return $this->record('auth', $action, $user, $user, metadata: $metadata, severity: $severity, request: $request, description: $description);
    }

    public function logTransaction(string $module, string $action, ?User $user, ?Model $auditable = null, ?array $oldValues = null, ?array $newValues = null, ?array $metadata = null, ?Request $request = null, ?string $description = null): AuditLog
    {
        return $this->record($module, $action, $user, $auditable, $oldValues, $newValues, $metadata, AuditLog::SEVERITY_INFO, $request, $description);
    }

    public function logAccess(?User $user, ?Request $request, int $statusCode, ?string $module = null, ?string $description = null, string $severity = AuditLog::SEVERITY_INFO): AccessLog
    {
        $accessLog = AccessLog::create([
            'user_id' => $user?->id,
            'route_name' => $request?->route()?->getName(),
            'module' => $module,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'status_code' => $statusCode,
        ]);

        if ($statusCode >= 400) {
            $this->record('access', 'access_denied', $user, null, metadata: [
                'route' => $request?->route()?->getName(),
                'status_code' => $statusCode,
            ], severity: $severity, request: $request, description: $description);
        }

        return $accessLog;
    }

    public function logError(string $module, string $errorType, string $message, ?User $user = null, ?Request $request = null, ?array $metadata = null, string $severity = AuditLog::SEVERITY_WARNING): ErrorLog
    {
        $errorLog = ErrorLog::create([
            'user_id' => $user?->id,
            'module' => $module,
            'ip_address' => $request?->ip(),
            'severity' => $severity,
            'error_type' => $errorType,
            'message' => $message,
            'stack_reference' => $metadata['stack_reference'] ?? null,
            'metadata_json' => $this->redact($metadata),
        ]);

        $this->record('errors', 'error_logged', $user, $errorLog, metadata: [
            'module' => $module,
            'error_type' => $errorType,
            'error_log_id' => $errorLog->id,
        ], severity: $severity, request: $request, description: $message);

        return $errorLog;
    }

    public function logSecurity(string $action, ?User $user, ?Request $request, ?string $description = null, ?array $metadata = null, string $severity = AuditLog::SEVERITY_WARNING): AuditLog
    {
        return $this->record('security', $action, $user, $user, metadata: $metadata, severity: $severity, request: $request, description: $description);
    }

    public function logLogin(?User $user, ?Request $request, string $status, string $reason): LoginLog
    {
        return LoginLog::create([
            'user_id' => $user?->id,
            'email_attempted' => $request?->input('login'),
            'status' => $status,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'reason' => $reason,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    public function redact(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        return $this->redactRecursive($values);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function redactRecursive(array $values): array
    {
        foreach ($values as $key => $value) {
            if ($this->isSecretKey((string) $key)) {
                $values[$key] = '[redacted]';
                continue;
            }

            if (is_array($value)) {
                $values[$key] = Arr::isAssoc($value)
                    ? $this->redactRecursive($value)
                    : array_map(fn ($item) => is_array($item) ? $this->redactRecursive($item) : $item, $value);
            }
        }

        return $values;
    }

    private function isSecretKey(string $key): bool
    {
        $normalized = strtolower($key);

        return collect(self::SECRET_KEYS)->contains(fn (string $secret) => str_contains($normalized, $secret));
    }
}
