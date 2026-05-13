<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Support\Facades\File;

class WarningService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    public function checkStorageUsage(): array
    {
        $bytes = $this->directorySize(storage_path());
        $configuredLimit = Setting::where('group', 'storage')->where('key', 'demo_capacity_mb')->value('value');
        $limitMb = (int) ($configuredLimit ?? 100);
        $limitBytes = max(1, $limitMb * 1024 * 1024);
        $percent = min(100, round(($bytes / $limitBytes) * 100, 2));
        $configuredThreshold = Setting::where('group', 'storage')->where('key', 'warning_threshold_percent')->value('value');
        $threshold = (int) ($configuredThreshold ?? 85);

        $payload = [
            'storage_bytes' => $bytes,
            'demo_capacity_mb' => $limitMb,
            'usage_percent' => $percent,
            'threshold_percent' => $threshold,
        ];

        if ($percent >= $threshold) {
            $this->notificationService->notifyRoleCodes(
                [Role::ADMIN],
                Notification::TYPE_WARNING,
                'Storage capacity warning',
                "Storage usage is {$percent}% of the configured demo capacity. Review old exports, logs, reports, and backups.",
                array_merge($payload, ['category' => 'warning'])
            );

            $this->auditService->record('system', 'storage_warning', null, metadata: $payload, severity: AuditLog::SEVERITY_WARNING, description: 'Storage usage crossed the configured warning threshold.');
        }

        return $payload;
    }

    public function notifyBackupFailure(string $message, array $metadata = []): void
    {
        $this->notificationService->notifyRoleCodes(
            [Role::ADMIN],
            Notification::TYPE_CRITICAL,
            'Backup failure',
            $message,
            array_merge($metadata, ['category' => 'critical'])
        );

        $this->auditService->record('backup', 'backup_failed', null, metadata: $metadata, severity: AuditLog::SEVERITY_CRITICAL, description: $message);
    }

    private function directorySize(string $path): int
    {
        if (! File::exists($path)) {
            return 0;
        }

        $bytes = 0;
        foreach (File::allFiles($path) as $file) {
            $bytes += $file->getSize();
        }

        return $bytes;
    }
}
