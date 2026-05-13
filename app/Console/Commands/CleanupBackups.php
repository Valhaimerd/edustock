<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class CleanupBackups extends Command
{
    protected $signature = 'edustock:backups:cleanup';

    protected $description = 'Delete expired, unprotected EduStock backup files according to retention settings.';

    public function handle(BackupService $backupService): int
    {
        $deleted = $backupService->cleanup();
        $this->info("Deleted {$deleted} expired backup record(s).");

        return self::SUCCESS;
    }
}
