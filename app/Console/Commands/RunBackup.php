<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'edustock:backup {type : database, files, full, or verify} {--notify : Keep compatibility with demo scripts; backup emails are already sent when configured}';

    protected $description = 'Run or verify EduStock backups.';

    public function handle(BackupService $backupService): int
    {
        $type = (string) $this->argument('type');

        if ($type === 'verify') {
            $results = $backupService->verify();
            foreach ($results as $result) {
                $this->line(sprintf(
                    '#%d %s exists=%s size=%d valid=%s',
                    $result['backup']->id,
                    $result['backup']->backup_type,
                    $result['exists'] ? 'yes' : 'no',
                    $result['size'],
                    $result['valid'] ? 'yes' : 'no'
                ));
            }

            $invalid = collect($results)->filter(fn ($result) => $result['backup']->status === 'success' && ! $result['valid'])->count();
            if ($invalid > 0) {
                $this->warn("Verification completed with {$invalid} invalid successful backup record(s).");
            }

            return self::SUCCESS;
        }

        if (! in_array($type, ['database', 'files', 'full'], true)) {
            $this->error('Type must be database, files, full, or verify.');

            return self::INVALID;
        }

        $record = $backupService->create($type, null, 'command');
        $this->info("Backup #{$record->id} {$record->backup_type} {$record->status}.");
        if ($this->option('notify')) {
            $this->line('Notification flag accepted. Configured backup notifications are handled by the backup service.');
        }

        if ($record->error_message) {
            $this->warn($record->error_message);
        }

        return $record->status === 'success' ? self::SUCCESS : self::FAILURE;
    }
}
