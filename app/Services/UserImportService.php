<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ImportBatch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserImportService
{
    public const COLUMNS = ['name', 'email', 'username', 'phone', 'status', 'roles', 'mfa_enabled'];

    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function templateCsv(): string
    {
        return implode(',', self::COLUMNS)."\n".
            'Demo User,demo.user@example.test,demo_user,555-0100,active,borrower,false'."\n";
    }

    public function preview(UploadedFile $file): array
    {
        $rows = $this->readRows($file->getRealPath());
        $seenEmails = [];
        $seenUsernames = [];

        foreach ($rows as $index => $row) {
            $errors = [];
            $line = $index + 2;
            $email = Str::lower(trim((string) ($row['email'] ?? '')));
            $username = trim((string) ($row['username'] ?? ''));
            $roleCodes = $this->roleCodes($row['roles'] ?? '');

            if (trim((string) ($row['name'] ?? '')) === '') {
                $errors[] = 'Name is required.';
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email must be valid.';
            } elseif (User::where('email', $email)->exists()) {
                $errors[] = 'Email already exists.';
            } elseif (in_array($email, $seenEmails, true)) {
                $errors[] = 'Duplicate email in file.';
            }

            if ($username !== '') {
                if (User::where('username', $username)->exists()) {
                    $errors[] = 'Username already exists.';
                } elseif (in_array($username, $seenUsernames, true)) {
                    $errors[] = 'Duplicate username in file.';
                }
            }

            if (! in_array(($row['status'] ?? ''), [User::STATUS_ACTIVE, User::STATUS_INACTIVE, User::STATUS_SUSPENDED, User::STATUS_LOCKED], true)) {
                $errors[] = 'Status must be active, inactive, suspended, or locked.';
            }

            if ($roleCodes === []) {
                $errors[] = 'At least one role code is required.';
            } else {
                $missing = array_diff($roleCodes, Role::whereIn('code', $roleCodes)->pluck('code')->all());
                if ($missing !== []) {
                    $errors[] = 'Unknown role code: '.implode(', ', $missing).'.';
                }
            }

            $seenEmails[] = $email;
            if ($username !== '') {
                $seenUsernames[] = $username;
            }

            $rows[$index] = [
                'line' => $line,
                'data' => array_merge($row, [
                    'email' => $email,
                    'username' => $username,
                    'roles' => implode('|', $roleCodes),
                    'mfa_enabled' => filter_var($row['mfa_enabled'] ?? false, FILTER_VALIDATE_BOOL),
                ]),
                'errors' => $errors,
            ];
        }

        return [
            'file_name' => $file->getClientOriginalName(),
            'rows' => $rows,
            'total_rows' => count($rows),
            'valid_count' => collect($rows)->filter(fn ($row) => $row['errors'] === [])->count(),
            'failure_count' => collect($rows)->reject(fn ($row) => $row['errors'] === [])->count(),
        ];
    }

    public function commit(array $preview, User $actor): ImportBatch
    {
        $rows = collect($preview['rows'] ?? []);
        $validRows = $rows->filter(fn ($row) => ($row['errors'] ?? []) === []);
        $failedRows = $rows->reject(fn ($row) => ($row['errors'] ?? []) === []);

        $batch = ImportBatch::create([
            'user_id' => $actor->id,
            'import_type' => 'users',
            'file_name' => (string) ($preview['file_name'] ?? 'users-import.csv'),
            'total_rows' => (int) ($preview['total_rows'] ?? $rows->count()),
            'success_count' => 0,
            'failure_count' => $failedRows->count(),
            'status' => ImportBatch::STATUS_PROCESSING,
            'metadata_json' => ['preview_valid_count' => $validRows->count()],
        ]);

        $created = 0;

        foreach ($validRows as $row) {
            $data = $row['data'];
            $roleCodes = $this->roleCodes($data['roles'] ?? '');
            $roles = Role::whereIn('code', $roleCodes)->get();

            if (User::where('email', $data['email'])->exists() || ($data['username'] && User::where('username', $data['username'])->exists())) {
                $failedRows->push([
                    'line' => $row['line'],
                    'data' => $data,
                    'errors' => ['Duplicate detected at commit time.'],
                ]);
                continue;
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'username' => $data['username'] ?: null,
                'phone' => $data['phone'] ?: null,
                'status' => $data['status'],
                'mfa_enabled' => (bool) $data['mfa_enabled'],
                'password' => Str::password(20),
                'primary_role_code' => $roles->first()?->code,
            ]);

            $user->roles()->sync($roles->mapWithKeys(fn (Role $role) => [
                $role->id => ['assigned_by' => $actor->id, 'assigned_at' => now()],
            ])->all());

            Password::sendResetLink(['email' => $user->email]);

            $this->auditService->record('users', 'user_imported', $actor, $user, newValues: Arr::only($user->toArray(), ['name', 'email', 'username', 'status', 'primary_role_code']));
            $created++;
        }

        $errorPath = $failedRows->isNotEmpty() ? $this->writeErrorReport($batch, $failedRows->values()->all()) : null;

        $batch->update([
            'success_count' => $created,
            'failure_count' => $failedRows->count(),
            'status' => ImportBatch::STATUS_COMPLETED,
            'error_report_path' => $errorPath,
            'metadata_json' => ['created_users' => $created],
        ]);

        $this->auditService->record('import', 'users_import_committed', $actor, $batch, metadata: [
            'success_count' => $created,
            'failure_count' => $failedRows->count(),
        ]);

        return $batch;
    }

    private function writeErrorReport(ImportBatch $batch, array $failedRows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['line', ...self::COLUMNS, 'errors']);

        foreach ($failedRows as $row) {
            $data = $row['data'] ?? [];
            fputcsv($handle, [
                $row['line'] ?? '',
                ...array_map(fn ($column) => $data[$column] ?? '', self::COLUMNS),
                implode(' | ', $row['errors'] ?? []),
            ]);
        }

        rewind($handle);
        $contents = stream_get_contents($handle);
        fclose($handle);

        $path = "imports/users/errors-{$batch->id}.csv";
        Storage::disk('local')->put($path, $contents);

        return $path;
    }

    private function readRows(string $path): array
    {
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle) ?: [];
        $header = array_map(fn ($value) => Str::snake(trim((string) $value)), $header);
        $rows = [];

        while (($line = fgetcsv($handle)) !== false) {
            if (count(array_filter($line, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach (self::COLUMNS as $column) {
                $index = array_search($column, $header, true);
                $row[$column] = $index === false ? '' : trim((string) ($line[$index] ?? ''));
            }
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private function roleCodes(string $value): array
    {
        return collect(preg_split('/[|,;]+/', $value) ?: [])
            ->map(fn ($role) => trim(Str::lower((string) $role)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
