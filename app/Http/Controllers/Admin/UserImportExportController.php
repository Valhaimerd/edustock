<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExportLog;
use App\Models\ImportBatch;
use App\Models\User;
use App\Services\AuditService;
use App\Services\UserImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserImportExportController extends Controller
{
    public function __construct(
        private readonly UserImportService $userImportService,
        private readonly AuditService $auditService,
    ) {
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('users.export'), 403);

        $users = User::query()
            ->with('roles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('name_search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('name_search')->toString().'%'))
            ->when($request->filled('email_search'), fn ($query) => $query->where('email', 'like', '%'.$request->string('email_search')->toString().'%'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderBy('name')
            ->get();

        ExportLog::create([
            'user_id' => $request->user()?->id,
            'module' => 'users',
            'format' => 'csv',
            'filters_json' => $request->query(),
        ]);

        $this->auditService->record('users', 'users_exported', $request->user(), metadata: [
            'count' => $users->count(),
        ], request: $request);

        return response()->streamDownload(function () use ($users) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['name', 'email', 'username', 'phone', 'status', 'roles', 'mfa_enabled', 'last_login_at']);
            foreach ($users as $user) {
                fputcsv($handle, [
                    $user->name,
                    $user->email,
                    $user->username,
                    $user->phone,
                    $user->status,
                    $user->roles->pluck('code')->join('|'),
                    $user->mfa_enabled ? 'true' : 'false',
                    $user->last_login_at?->toDateTimeString(),
                ]);
            }
            fclose($handle);
        }, 'users.csv', ['Content-Type' => 'text/csv']);
    }

    public function template(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('users.import'), 403);

        return response()->streamDownload(
            fn () => print $this->userImportService->templateCsv(),
            'users-import-template.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    public function preview(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('users.import'), 403);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $preview = $this->userImportService->preview($validated['file']);
        $request->session()->put('users_import_preview', $preview);

        return redirect()->route('admin.users.index')->with('status', 'User import preview prepared.');
    }

    public function commit(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('users.import'), 403);

        $preview = $request->session()->get('users_import_preview');
        if (! is_array($preview)) {
            return redirect()->route('admin.users.index')->withErrors(['file' => 'Preview a user import file before committing.']);
        }

        $batch = $this->userImportService->commit($preview, $request->user());
        $request->session()->forget('users_import_preview');

        return redirect()->route('admin.users.index')->with('status', "User import completed: {$batch->success_count} success, {$batch->failure_count} failed.");
    }

    public function errors(Request $request, ImportBatch $batch)
    {
        abort_unless($request->user()?->hasPermission('users.import'), 403);
        abort_unless($batch->import_type === 'users' && $batch->error_report_path, 404);

        return Storage::disk('local')->download($batch->error_report_path, 'users-import-errors-'.$batch->id.'.csv');
    }
}
