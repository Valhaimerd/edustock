<?php

namespace App\Console\Commands;

use App\Models\AccessLog;
use App\Models\AuditLog;
use App\Models\ErrorLog;
use App\Models\LoginLog;
use App\Services\AuditService;
use Illuminate\Console\Command;

class ArchiveLogs extends Command
{
    protected $signature = 'edustock:logs:archive {--days=90}';

    protected $description = 'Mark EduStock logs older than the retention window as archived.';

    public function handle(AuditService $auditService): int
    {
        $cutoff = now()->subDays((int) $this->option('days'));
        $counts = [
            'audit_logs' => AuditLog::whereNull('archived_at')->where('created_at', '<', $cutoff)->update(['archived_at' => now()]),
            'login_logs' => LoginLog::whereNull('archived_at')->where('created_at', '<', $cutoff)->update(['archived_at' => now()]),
            'access_logs' => AccessLog::whereNull('archived_at')->where('created_at', '<', $cutoff)->update(['archived_at' => now()]),
            'error_logs' => ErrorLog::whereNull('archived_at')->where('created_at', '<', $cutoff)->update(['archived_at' => now()]),
        ];

        $auditService->record('audit', 'logs_archived', null, metadata: ['cutoff' => $cutoff->toDateTimeString(), 'counts' => $counts], description: 'Archived logs older than retention window.');
        $this->info('Archived logs: '.json_encode($counts));

        return self::SUCCESS;
    }
}
