<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackupRecord;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index(BackupService $backupService, SettingsService $settingsService): View
    {
        return view('admin.backups.index', [
            'backups' => BackupRecord::with('triggeredBy')->latest()->paginate(20),
            'verification' => session('verification', []),
            'backupSettings' => $settingsService->allGrouped()['backup'] ?? [],
        ]);
    }

    public function store(Request $request, BackupService $backupService): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:database,files,full'],
        ]);

        $record = $backupService->create($validated['type'], $request->user(), 'manual');

        return back()->with('status', ucfirst($record->backup_type).' backup '.$record->status.'.');
    }

    public function verify(BackupService $backupService): RedirectResponse
    {
        $results = collect($backupService->verify())->map(fn ($result) => [
            'id' => $result['backup']->id,
            'valid' => $result['valid'],
            'exists' => $result['exists'],
            'size' => $result['size'],
        ])->all();

        return back()->with('status', 'Backup verification completed.')->with('verification', $results);
    }

    public function download(BackupRecord $backup, AuditService $auditService): StreamedResponse
    {
        abort_unless($backup->file_path && Storage::disk(config('backup.disk', 'local'))->exists($backup->file_path), 404);

        $auditService->record('backup', 'backup_downloaded', auth()->user(), $backup, metadata: [
            'backup_id' => $backup->id,
            'file_path' => $backup->file_path,
        ]);

        return Storage::disk(config('backup.disk', 'local'))->download($backup->file_path);
    }
}
