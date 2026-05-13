<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\FiltersLogs;
use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccessLogController extends Controller
{
    use FiltersLogs;

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('audit.view'), 403);

        return view('admin.logs.access.index', [
            'logs' => $this->filtered($request)->paginate($this->perPage($request))->withQueryString(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function export(Request $request)
    {
        abort_unless($request->user()?->hasPermission('audit.export'), 403);
        $rows = $this->filtered($request)->with('user')->get()->map(fn (AccessLog $log) => [
            $log->id, $log->created_at, $log->user?->email, $log->route_name, $log->module, $log->status_code, $log->ip_address, $log->archived_at,
        ]);

        return $this->streamCsv('access-logs.csv', ['id', 'created_at', 'user', 'route', 'module', 'status', 'ip', 'archived_at'], $rows);
    }

    private function filtered(Request $request)
    {
        $query = AccessLog::query()->with('user');
        $this->archivedFilter($query, $request);

        return $query
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(function ($query) use ($search) {
                    $query->where('route_name', 'like', "%{$search}%")
                        ->orWhere('module', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('module'), fn ($query) => $query->where('module', $request->query('module')))
            ->when($request->filled('status'), fn ($query) => $query->where('status_code', $request->integer('status')))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('date_to')))
            ->latest();
    }
}
