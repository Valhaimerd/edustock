<?php

namespace App\Console\Commands;

use App\Services\WarningService;
use Illuminate\Console\Command;

class CheckStorageWarning extends Command
{
    protected $signature = 'edustock:storage:check';

    protected $description = 'Check EduStock storage usage and notify administrators when it crosses the warning threshold.';

    public function handle(WarningService $warningService): int
    {
        $payload = $warningService->checkStorageUsage();
        $this->info('Storage usage: '.json_encode($payload));

        return self::SUCCESS;
    }
}
