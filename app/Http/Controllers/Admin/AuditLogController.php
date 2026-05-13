<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\FiltersLogs;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    use FiltersLogs;

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('audit.view'), 403);

        return view('admin.logs.audit.index', [
            'logs' => $this->filtered($request)->paginate($this->perPage($request))->withQueryString(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function show(Request $request, AuditLog $auditLog): View
    {
        abort_unless($request->user()?->hasPermission('audit.view'), 403);

        return view('admin.logs.audit.show', ['log' => $auditLog->load('user')]);
    }

    public function export(Request $request)
    {
        abort_unless($request->user()?->hasPermission('audit.export'), 403);

        $rows = $this->filtered($request)->with('user')->get()->map(fn (AuditLog $log) => [
            $log->id,
            $log->created_at,
            $log->user?->email,
            $log->module,
            $log->action,
            $log->severity,
            $log->ip_address,
            $log->description,
            $log->archived_at,
        ]);

        return $this->streamCsv('audit-logs.csv', ['id', 'created_at', 'user', 'module', 'action', 'severity', 'ip', 'description', 'archived_at'], $rows);
    }

    private function filtered(Request $request)
    {
        $query = AuditLog::query()->with('user');
        $this->archivedFilter($query, $request);

        return $query
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(function ($query) use ($search) {
                    $query->where('module', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('module_search'), fn ($query) => $query->where('module', 'like', '%'.$request->string('module_search')->toString().'%'))
            ->when($request->filled('action_search'), fn ($query) => $query->where('action', 'like', '%'.$request->string('action_search')->toString().'%'))
            ->when($request->filled('actor_search'), fn ($query) => $query->whereHas('user', fn ($user) => $user->where('name', 'like', '%'.$request->string('actor_search')->toString().'%')->orWhere('email', 'like', '%'.$request->string('actor_search')->toString().'%')))
            ->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('module'), fn ($query) => $query->where('module', $request->query('module')))
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->query('action')))
            ->when($request->filled('severity'), fn ($query) => $query->where('severity', $request->query('severity')))
            ->when($request->boolean('suspicious'), function ($query) {
                $query->where(function ($query) {
                    $query->whereIn('severity', [AuditLog::SEVERITY_WARNING, AuditLog::SEVERITY_CRITICAL])
                        ->orWhereIn('action', [
                            'login_failed',
                            'account_locked',
                            'access_denied',
                            'backup_failed',
                            'storage_warning',
                            'critical_alert_sent',
                            'alert_test_email_sent',
                        ]);
                });
            })
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('date_to')))
            ->latest();
    }
}
