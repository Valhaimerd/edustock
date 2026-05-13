<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BackupRecord;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class BackupService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
        private readonly SettingsService $settingsService,
    ) {
    }

    public function create(string $type, ?User $actor = null, string $trigger = 'manual'): BackupRecord
    {
        if (! in_array($type, ['database', 'files', 'full'], true)) {
            throw new RuntimeException('Unsupported backup type.');
        }

        $record = BackupRecord::create([
            'backup_type' => $type,
            'status' => BackupRecord::STATUS_RUNNING,
            'destination' => $this->destinationLabel(),
            'triggered_by' => $actor?->id,
            'started_at' => now(),
            'metadata_json' => [
                'trigger' => $trigger,
                'retention_days' => $this->retentionDays(),
                'external_destination' => $this->externalDestinationLabel(),
                'destination_status' => $this->destinationStatus(),
            ],
        ]);

        $this->auditService->record('backup', 'backup_started', $actor, $record, metadata: [
            'type' => $type,
            'trigger' => $trigger,
        ]);

        try {
            $absolutePath = match ($type) {
                'database' => $this->createDatabaseBackup($record),
                'files' => $this->createFilesBackup($record),
                'full' => $this->createFullBackup($record),
            };

            clearstatcache(true, $absolutePath);
            $size = filesize($absolutePath) ?: 0;

            if (! is_file($absolutePath) || $size <= 0) {
                throw new RuntimeException('Backup file was not created or is empty.');
            }

            $record->update([
                'status' => BackupRecord::STATUS_SUCCESS,
                'file_size' => $size,
                'checksum_sha256' => hash_file('sha256', $absolutePath),
                'finished_at' => now(),
                'completed_at' => now(),
                'metadata_json' => array_merge($record->metadata_json ?? [], [
                    'verified_at_creation' => true,
                    'pg_dump_available' => $type === 'files' ? null : (bool) $this->findPgDump(),
                ]),
            ]);

            $this->notify($record->fresh(), true);
            $this->auditService->record('backup', 'backup_succeeded', $actor, $record, metadata: [
                'type' => $type,
                'size' => $size,
            ]);
        } catch (\Throwable $exception) {
            $record->update([
                'status' => BackupRecord::STATUS_FAILED,
                'error_message' => $this->safeError($exception->getMessage()),
                'finished_at' => now(),
                'completed_at' => now(),
            ]);

            $this->notify($record->fresh(), false);
            $this->auditService->record('backup', 'backup_failed', $actor, $record, metadata: [
                'type' => $type,
                'error' => $this->safeError($exception->getMessage()),
            ], severity: AuditLog::SEVERITY_CRITICAL);
        }

        return $record->fresh();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function verify(?BackupRecord $record = null): array
    {
        $records = $record ? collect([$record]) : BackupRecord::latest()->get();

        return $records->map(function (BackupRecord $backup) {
            $absolutePath = $backup->file_path ? Storage::disk($this->disk())->path($backup->file_path) : null;
            $exists = $absolutePath && is_file($absolutePath);
            $size = $exists ? (filesize($absolutePath) ?: 0) : 0;
            $checksum = $exists && $size > 0 ? hash_file('sha256', $absolutePath) : null;
            $valid = $exists && $size > 0 && $checksum && $checksum === $backup->checksum_sha256;

            $this->auditService->record('backup', 'backup_verified', auth()->user(), $backup, metadata: [
                'exists' => $exists,
                'size' => $size,
                'checksum_matches' => $checksum === $backup->checksum_sha256,
                'valid' => $valid,
            ]);

            return [
                'backup' => $backup,
                'exists' => $exists,
                'size' => $size,
                'checksum' => $checksum,
                'valid' => $valid,
            ];
        })->all();
    }

    public function cleanup(?User $actor = null): int
    {
        $deleted = 0;

        BackupRecord::query()
            ->whereNotIn('status', [BackupRecord::STATUS_PROTECTED, BackupRecord::STATUS_DELETED])
            ->get()
            ->each(function (BackupRecord $backup) use (&$deleted) {
                if ($backup->retention_state !== 'expired') {
                    return;
                }

                if ($backup->file_path && Storage::disk($this->disk())->exists($backup->file_path)) {
                    Storage::disk($this->disk())->delete($backup->file_path);
                }

                $backup->update([
                    'status' => BackupRecord::STATUS_DELETED,
                    'metadata_json' => array_merge($backup->metadata_json ?? [], ['deleted_at' => now()->toISOString()]),
                ]);
                $deleted++;
            });

        $this->auditService->record('backup', 'backup_cleanup', $actor, metadata: [
            'deleted_count' => $deleted,
            'retention_days' => $this->retentionDays(),
        ]);

        return $deleted;
    }

    public function databaseCreationCommand(): string
    {
        return 'psql -U postgres -c "CREATE DATABASE \"EduStock\" OWNER postgres;"';
    }

    public function pgDumpFallbackCommand(): string
    {
        return 'pg_dump -U postgres -d "EduStock" > docs/database/sql-dumps/edustock.sql';
    }

    private function createDatabaseBackup(BackupRecord $record): string
    {
        $path = $this->relativePath($record, 'sql');
        $absolutePath = Storage::disk($this->disk())->path($path);
        $this->ensureDirectory(dirname($absolutePath));

        $pgDump = $this->findPgDump();

        if (! $pgDump) {
            throw new RuntimeException('pg_dump is unavailable. Install PostgreSQL client tools, add pg_dump to PATH, or set PG_DUMP_PATH. Fallback: '.$this->pgDumpFallbackCommand());
        }

        $connection = Config::get('database.default');
        $database = Config::get("database.connections.{$connection}");
        $command = [
            $pgDump,
            '-h', (string) ($database['host'] ?? '127.0.0.1'),
            '-p', (string) ($database['port'] ?? 5432),
            '-U', (string) ($database['username'] ?? 'postgres'),
            '-d', (string) ($database['database'] ?? 'EduStock'),
            '-f', $absolutePath,
        ];

        $env = [];
        if (! empty($database['password'])) {
            $env['PGPASSWORD'] = (string) $database['password'];
        }

        $process = new Process($command, base_path(), $env, null, 120);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'pg_dump failed.');
        }

        $record->update(['file_path' => $path]);

        return $absolutePath;
    }

    private function createFilesBackup(BackupRecord $record): string
    {
        $path = $this->relativePath($record, 'zip');
        $absolutePath = Storage::disk($this->disk())->path($path);
        $this->ensureDirectory(dirname($absolutePath));
        $this->zipDirectory(storage_path('app/public'), $absolutePath, 'uploads');
        $record->update(['file_path' => $path]);

        return $absolutePath;
    }

    private function createFullBackup(BackupRecord $record): string
    {
        $path = $this->relativePath($record, 'zip');
        $absolutePath = Storage::disk($this->disk())->path($path);
        $this->ensureDirectory(dirname($absolutePath));

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('ZipArchive PHP extension is required for file and full backups.');
        }

        $zip = new ZipArchive();
        if ($zip->open($absolutePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create full backup archive.');
        }

        $dbPath = null;
        $pgDump = $this->findPgDump();
        if (! $pgDump) {
            $zip->close();
            @unlink($absolutePath);
            throw new RuntimeException('pg_dump is unavailable. Install PostgreSQL client tools, add pg_dump to PATH, or set PG_DUMP_PATH. Fallback: '.$this->pgDumpFallbackCommand());
        }

        $dbPath = $this->dumpDatabaseToTemp($pgDump);
        $zip->addFile($dbPath, 'database/edustock.sql');
        $zip->addFromString('manifest.json', json_encode([
            'type' => 'full',
            'created_at' => now()->toISOString(),
            'includes' => ['database', 'uploads'],
        ], JSON_PRETTY_PRINT));
        $this->addDirectoryToZip($zip, storage_path('app/public'), 'uploads');
        $zip->close();
        @unlink($dbPath);

        $record->update(['file_path' => $path]);

        return $absolutePath;
    }

    private function dumpDatabaseToTemp(string $pgDump): string
    {
        $path = tempnam(sys_get_temp_dir(), 'edustock_db_');
        if (! $path) {
            throw new RuntimeException('Unable to create temporary database dump path.');
        }

        $connection = Config::get('database.default');
        $database = Config::get("database.connections.{$connection}");
        $command = [
            $pgDump,
            '-h', (string) ($database['host'] ?? '127.0.0.1'),
            '-p', (string) ($database['port'] ?? 5432),
            '-U', (string) ($database['username'] ?? 'postgres'),
            '-d', (string) ($database['database'] ?? 'EduStock'),
            '-f', $path,
        ];

        $process = new Process($command, base_path(), empty($database['password']) ? [] : ['PGPASSWORD' => (string) $database['password']], null, 120);
        $process->run();

        if (! $process->isSuccessful()) {
            @unlink($path);
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'pg_dump failed.');
        }

        return $path;
    }

    private function zipDirectory(string $sourceDirectory, string $targetPath, string $rootName): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('ZipArchive PHP extension is required for file and full backups.');
        }

        $zip = new ZipArchive();
        if ($zip->open($targetPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create backup archive.');
        }

        $zip->addFromString('manifest.json', json_encode([
            'type' => 'files',
            'created_at' => now()->toISOString(),
            'source' => $rootName,
        ], JSON_PRETTY_PRINT));
        $this->addDirectoryToZip($zip, $sourceDirectory, $rootName);
        $zip->close();
    }

    private function addDirectoryToZip(ZipArchive $zip, string $sourceDirectory, string $rootName): void
    {
        if (! is_dir($sourceDirectory)) {
            $zip->addEmptyDir($rootName);

            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDirectory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $relative = str_replace('\\', '/', $rootName.'/'.Str::after($file->getPathname(), rtrim($sourceDirectory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR));
            $zip->addFile($file->getPathname(), $relative);
        }
    }

    private function findPgDump(): ?string
    {
        $configured = config('backup.pg_dump_path');
        if ($configured && is_file($configured)) {
            return $configured;
        }

        $command = PHP_OS_FAMILY === 'Windows' ? ['where.exe', 'pg_dump'] : ['sh', '-lc', 'command -v pg_dump'];
        $process = new Process($command);
        $process->run();

        if (! $process->isSuccessful()) {
            return null;
        }

        $path = trim(Str::before($process->getOutput(), PHP_EOL));

        return $path !== '' ? $path : null;
    }

    private function relativePath(BackupRecord $record, string $extension): string
    {
        return 'backups/'.now()->format('Y/m').'/edustock-'.$record->backup_type.'-'.$record->id.'-'.now()->format('Ymd-His').'.'.$extension;
    }

    private function disk(): string
    {
        return config('backup.disk', 'local');
    }

    private function retentionDays(): int
    {
        return max(1, $this->settingsService->integer('backup', 'retention_days', config('backup.retention_days', 30)));
    }

    private function destinationLabel(): string
    {
        return match ($this->destinationStatus()) {
            'email' => 'local protected storage + email notification',
            'cloud_configured_demo' => 'cloud-configured demo destination',
            'external_drive_demo' => 'external-drive demo destination',
            default => $this->settingsService->string('backup', 'destination', 'local protected storage'),
        };
    }

    private function destinationStatus(): string
    {
        $status = $this->settingsService->string('backup', 'destination_status', 'local');

        return in_array($status, ['local', 'email', 'cloud_configured_demo', 'external_drive_demo'], true) ? $status : 'local';
    }

    private function externalDestinationLabel(): string
    {
        return config('backup.external_disk') ?: $this->settingsService->string('backup', 'external_destination', 'simulated/configured disk placeholder');
    }

    private function notify(BackupRecord $record, bool $success): void
    {
        $title = $success ? 'EduStock backup completed' : 'EduStock backup failed';
        $message = $success
            ? "The {$record->backup_type} backup completed successfully."
            : "The {$record->backup_type} backup failed: {$record->error_message}";

        $this->notificationService->notifyAdmins($success ? Notification::TYPE_SYSTEM : Notification::TYPE_CRITICAL, $title, $message, [
            'category' => 'backup',
            'backup_id' => $record->id,
        ]);

        $recipient = $this->settingsService->string('backup', 'recipient_email', (string) config('backup.recipient_email', ''));
        if ($recipient) {
            Mail::raw($message, fn ($mail) => $mail->to($recipient)->subject($title));
        }
    }

    private function safeError(string $message): string
    {
        return Str::limit(strip_tags($message), 1000, '');
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create backup directory.');
        }
    }
}
