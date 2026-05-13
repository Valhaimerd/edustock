<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BackupRecord;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\ErrorLog;
use App\Models\Item;
use App\Models\Notification;
use App\Models\ReturnRecord;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\UserSession;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DashboardService
{
    public function payload(User $user, Request $request, ?string $mode = null): array
    {
        $started = microtime(true);
        [$start, $end, $filters] = $this->resolveRange($request);
        $role = $this->roleFor($user, $mode);

        $payload = [
            'role' => $role,
            'filters' => $filters,
            'cards' => $this->cards($user, $role, $start, $end),
            'charts' => $this->charts($user, $role, $start, $end),
            'quick_actions' => $this->quickActions($user, $role),
            'activities' => $this->activities($user, $role),
            'health' => $this->health($start, $end),
        ];

        $payload['health']['generation_ms'] = round((microtime(true) - $started) * 1000, 2);

        return $payload;
    }

    private function resolveRange(Request $request): array
    {
        $period = $request->string('period', 'week')->toString();
        $today = now();

        [$start, $end] = match ($period) {
            'today' => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
            'month' => [$today->copy()->startOfMonth(), $today->copy()->endOfDay()],
            'custom' => [
                Carbon::parse($request->input('date_from', $today->copy()->subDays(6)->toDateString()))->startOfDay(),
                Carbon::parse($request->input('date_to', $today->toDateString()))->endOfDay(),
            ],
            default => [$today->copy()->subDays(6)->startOfDay(), $today->copy()->endOfDay()],
        };

        if ($end->lt($start)) {
            $end = $start->copy()->endOfDay();
        }

        return [$start, $end, [
            'period' => in_array($period, ['today', 'week', 'month', 'custom'], true) ? $period : 'week',
            'date_from' => $start->toDateString(),
            'date_to' => $end->toDateString(),
        ]];
    }

    private function roleFor(User $user, ?string $mode): string
    {
        if ($mode === 'admin' || $user->hasRole(Role::ADMIN)) {
            return 'admin';
        }

        if ($user->hasRole(Role::INVENTORY_STAFF)) {
            return 'staff';
        }

        if ($user->hasRole(Role::AUDITOR)) {
            return 'auditor';
        }

        return 'borrower';
    }

    private function cards(User $user, string $role, CarbonInterface $start, CarbonInterface $end): array
    {
        if ($role === 'borrower') {
            return [
                $this->card('own_active_requests', 'Active requests', BorrowRequest::where('borrower_id', $user->id)->whereIn('status', BorrowRequest::ACTIVE_STATUSES)->count(), 'info', route('my-requests.index')),
                $this->card('own_pending_requests', 'Pending requests', BorrowRequest::where('borrower_id', $user->id)->where('status', BorrowRequest::STATUS_PENDING)->count(), 'warning', route('my-requests.index')),
                $this->card('own_overdue_requests', 'Overdue requests', BorrowRequest::where('borrower_id', $user->id)->where('status', BorrowRequest::STATUS_OVERDUE)->count(), 'danger', route('my-requests.index')),
                $this->card('own_damaged_lost_requests', 'Damaged or lost', BorrowRequest::where('borrower_id', $user->id)->whereIn('status', [BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST])->count(), 'danger', route('my-requests.index')),
                $this->card('unread_notifications', 'Unread notifications', Notification::where('user_id', $user->id)->whereNull('read_at')->count(), 'success', route('notifications.index')),
            ];
        }

        $cards = [];

        if ($role === 'admin' || $role === 'auditor') {
            $cards[] = $this->card('total_users', 'Total users', User::count(), 'neutral', Route::has('admin.users.index') ? route('admin.users.index') : null);
            $cards[] = $this->card('active_users', 'Active users', User::where('status', User::STATUS_ACTIVE)->count(), 'success', Route::has('admin.users.index') ? route('admin.users.index') : null);
            $cards[] = $this->card('new_registrations', 'New registrations', User::whereBetween('created_at', [$start, $end])->count(), 'info', Route::has('admin.users.index') ? route('admin.users.index') : null);
        }

        $cards[] = $this->card('total_items', 'Total items', Item::count(), 'neutral', route('inventory.items.index'));
        $cards[] = $this->card('available_items', 'Available items', Item::sum('quantity_available'), 'success', route('inventory.items.index'));
        $cards[] = $this->card('borrowed_items', 'Borrowed items', BorrowRequest::whereIn('status', [BorrowRequest::STATUS_RELEASED, BorrowRequest::STATUS_OVERDUE, BorrowRequest::STATUS_PARTIALLY_RETURNED])->count(), 'info', route('staff.borrow-requests.index'));
        $cards[] = $this->card('low_stock_items', 'Low stock', Item::whereColumn('quantity_available', '<=', 'low_stock_threshold')->count(), 'warning', route('inventory.items.index'));
        $cards[] = $this->card('overdue_items', 'Overdue', BorrowRequest::where('status', BorrowRequest::STATUS_OVERDUE)->count(), 'danger', route('borrowing.overdue'));
        $cards[] = $this->card('damaged_lost_items', 'Damaged or lost', BorrowRequest::whereIn('status', [BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST])->count(), 'danger', route('borrowing.damaged-lost'));
        $cards[] = $this->card('pending_borrow_requests', 'Pending requests', BorrowRequest::where('status', BorrowRequest::STATUS_PENDING)->count(), 'warning', route('staff.borrow-requests.index'));

        if ($role === 'admin' || $role === 'auditor') {
            $backup = BackupRecord::latest('created_at')->first();
            $cards[] = $this->card('backup_status', 'Latest backup', $backup ? ucfirst($backup->status) : 'None', $backup?->status === BackupRecord::STATUS_SUCCESS ? 'success' : 'warning', Route::has('settings.index') ? route('settings.index') : null);
            $cards[] = $this->card('storage_usage', 'Storage usage', $this->storageUsage()['usage_percent'].'%', 'info', Route::has('settings.index') ? route('settings.index') : null);
            $cards[] = $this->card('error_count', 'Open errors', ErrorLog::whereNull('resolved_at')->whereBetween('created_at', [$start, $end])->count(), 'danger', Route::has('admin.error-logs.index') ? route('admin.error-logs.index') : null);
            $cards[] = $this->card('active_now', 'Active now', $this->activeNow(), 'success', Route::has('admin.users.index') ? route('admin.users.index') : null);
            $cards[] = $this->card('failed_actions', 'Failed actions', AuditLog::whereIn('severity', [AuditLog::SEVERITY_WARNING, AuditLog::SEVERITY_CRITICAL])->whereBetween('created_at', [$start, $end])->count(), 'warning', Route::has('admin.audit-logs.index') ? route('admin.audit-logs.index') : null);
            $cards[] = $this->card('suspicious_activity', 'Suspicious activity', $this->suspiciousQuery($start, $end)->count(), 'danger', Route::has('admin.audit-logs.index') ? route('admin.audit-logs.index', ['suspicious' => 1]) : null);
        }

        return $cards;
    }

    private function charts(User $user, string $role, CarbonInterface $start, CarbonInterface $end): array
    {
        $labels = $this->dateLabels($start, $end);

        return [
            'user_registrations' => [
                'type' => 'line',
                'title' => 'User registrations',
                'labels' => $labels,
                'datasets' => [
                    ['label' => 'New users', 'data' => $role === 'borrower' ? array_fill(0, count($labels), 0) : $this->dailyCounts(User::query(), 'created_at', $start, $end)],
                ],
            ],
            'borrow_trends' => [
                'type' => 'line',
                'title' => 'Borrow and return trend',
                'labels' => $labels,
                'datasets' => [
                    ['label' => 'Submitted', 'data' => $this->dailyCounts($this->borrowScope(BorrowRequest::query(), $user, $role), 'created_at', $start, $end)],
                    ['label' => 'Released', 'data' => $this->dailyCounts($this->borrowScope(BorrowRequest::query()->whereNotNull('released_at'), $user, $role), 'released_at', $start, $end)],
                    ['label' => 'Returned', 'data' => $this->dailyCounts($this->returnScope(ReturnRecord::query(), $user, $role), 'created_at', $start, $end)],
                ],
            ],
            'inventory_distribution' => [
                'type' => 'doughnut',
                'title' => 'Inventory status',
                'labels' => Item::query()->select('availability_status')->distinct()->pluck('availability_status')->map(fn ($status) => str_replace('_', ' ', ucfirst($status)))->values()->all(),
                'datasets' => [
                    ['label' => 'Items', 'data' => Item::query()->select('availability_status')->distinct()->pluck('availability_status')->map(fn ($status) => Item::where('availability_status', $status)->count())->values()->all()],
                ],
            ],
            'low_stock_by_category' => [
                'type' => 'bar',
                'title' => 'Low stock by category',
                'labels' => Category::query()->orderBy('name')->pluck('name')->all(),
                'datasets' => [
                    ['label' => 'Low stock items', 'data' => Category::query()->orderBy('name')->get()->map(fn (Category $category) => Item::where('category_id', $category->id)->whereColumn('quantity_available', '<=', 'low_stock_threshold')->count())->values()->all()],
                ],
            ],
            'feature_activity' => [
                'type' => 'bar',
                'title' => 'Feature activity',
                'labels' => $this->moduleActivity($role, $user, $start, $end)->keys()->values()->all(),
                'datasets' => [
                    ['label' => 'Audit events', 'data' => $this->moduleActivity($role, $user, $start, $end)->values()->all()],
                ],
            ],
        ];
    }

    private function activities(User $user, string $role): array
    {
        return [
            'audit_logs' => $this->auditScope(AuditLog::query()->with('user')->latest(), $user, $role)->limit(6)->get()->map(fn (AuditLog $log) => [
                'label' => $log->action,
                'meta' => trim(($log->module ?? 'system').' · '.($log->user?->name ?? 'System')),
                'time' => $log->created_at?->diffForHumans(),
                'tone' => $log->severity,
            ])->all(),
            'borrow_requests' => $this->borrowScope(BorrowRequest::query()->with('borrower')->latest(), $user, $role)->limit(6)->get()->map(fn (BorrowRequest $request) => [
                'label' => $request->request_no,
                'meta' => trim(str_replace('_', ' ', ucfirst($request->status)).' · '.$request->borrower?->name),
                'time' => $request->created_at?->diffForHumans(),
                'tone' => $request->status,
            ])->all(),
            'stock_movements' => $role === 'borrower' ? [] : StockMovement::with('item')->latest()->limit(6)->get()->map(fn (StockMovement $movement) => [
                'label' => $movement->item?->name ?? 'Inventory item',
                'meta' => $movement->movement_type.' · '.$movement->quantity_changed,
                'time' => $movement->created_at?->diffForHumans(),
                'tone' => $movement->movement_type,
            ])->all(),
        ];
    }

    private function health(CarbonInterface $start, CarbonInterface $end): array
    {
        try {
            DB::connection()->getPdo();
            $database = ['status' => 'connected', 'label' => 'Connected'];
        } catch (Throwable $exception) {
            $database = ['status' => 'failed', 'label' => 'Failed'];
        }

        $backup = BackupRecord::latest('created_at')->first();

        return [
            'database' => $database,
            'storage' => $this->storageUsage(),
            'latest_backup' => $backup ? [
                'status' => $backup->status,
                'label' => ucfirst($backup->status),
                'time' => $backup->started_at?->diffForHumans() ?? $backup->created_at?->diffForHumans(),
            ] : ['status' => 'none', 'label' => 'No backup yet', 'time' => null],
            'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
            'error_count' => ErrorLog::whereNull('resolved_at')->whereBetween('created_at', [$start, $end])->count(),
            'active_now' => $this->activeNow(),
            'page_load_estimate_ms' => $this->pageLoadEstimate($start, $end),
            'suspicious_activity' => $this->suspiciousQuery($start, $end)->count(),
        ];
    }

    private function quickActions(User $user, string $role): array
    {
        $actions = [
            ['key' => 'new_request', 'label' => 'New Request', 'permission' => 'borrowing.request', 'route' => 'borrow-requests.create', 'read_only' => false, 'roles' => ['borrower']],
            ['key' => 'my_requests', 'label' => 'My Requests', 'permission' => 'borrowing.view', 'route' => 'my-requests.index', 'read_only' => true, 'roles' => ['borrower']],
            ['key' => 'add_item', 'label' => 'Add Item', 'permission' => 'inventory.create', 'route' => 'inventory.items.create', 'read_only' => false, 'roles' => ['admin', 'staff']],
            ['key' => 'create_user', 'label' => 'Create User', 'permission' => 'users.create', 'route' => 'admin.users.create', 'read_only' => false, 'roles' => ['admin']],
            ['key' => 'pending_requests', 'label' => 'Pending Requests', 'permission' => 'borrowing.view', 'route' => 'staff.borrow-requests.index', 'read_only' => true, 'roles' => ['admin', 'staff']],
            ['key' => 'generate_report', 'label' => 'Generate Report', 'permission' => 'reports.generate', 'route' => 'reports.index', 'read_only' => true, 'roles' => ['admin', 'staff', 'auditor']],
            ['key' => 'backup_now', 'label' => 'Backup Now', 'permission' => 'backups.create', 'route' => 'settings.index', 'read_only' => false, 'roles' => ['admin']],
            ['key' => 'import_items', 'label' => 'Import Items', 'permission' => 'inventory.import', 'route' => 'inventory.items.index', 'read_only' => false, 'roles' => ['admin', 'staff']],
            ['key' => 'view_logs', 'label' => 'View Logs', 'permission' => 'audit.view', 'route' => 'admin.audit-logs.index', 'read_only' => true, 'roles' => ['admin', 'auditor']],
        ];

        return collect($actions)
            ->filter(fn ($action) => Route::has($action['route']) && $user->hasPermission($action['permission']))
            ->filter(fn ($action) => in_array($role, $action['roles'], true))
            ->filter(fn ($action) => $role !== 'auditor' || $action['read_only'])
            ->map(fn ($action) => [
                'key' => $action['key'],
                'label' => $action['label'],
                'url' => route($action['route']),
                'read_only' => $action['read_only'],
            ])
            ->values()
            ->all();
    }

    private function card(string $key, string $label, int|string $value, string $tone = 'neutral', ?string $href = null): array
    {
        return compact('key', 'label', 'value', 'tone', 'href');
    }

    private function borrowScope(Builder $query, User $user, string $role): Builder
    {
        return $role === 'borrower' ? $query->where('borrower_id', $user->id) : $query;
    }

    private function returnScope(Builder $query, User $user, string $role): Builder
    {
        if ($role !== 'borrower') {
            return $query;
        }

        return $query->whereHas('borrowRequestItem.borrowRequest', fn (Builder $borrow) => $borrow->where('borrower_id', $user->id));
    }

    private function auditScope(Builder $query, User $user, string $role): Builder
    {
        return $role === 'borrower' ? $query->where('user_id', $user->id) : $query;
    }

    private function dateLabels(CarbonInterface $start, CarbonInterface $end): array
    {
        return collect(CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()))
            ->map(fn (CarbonInterface $date) => $date->format('Y-m-d'))
            ->values()
            ->all();
    }

    private function dailyCounts(Builder $query, string $column, CarbonInterface $start, CarbonInterface $end): array
    {
        $counts = (clone $query)
            ->whereBetween($column, [$start, $end])
            ->selectRaw("DATE({$column}) as bucket, COUNT(*) as total")
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        return collect($this->dateLabels($start, $end))
            ->map(fn (string $date) => (int) ($counts[$date] ?? 0))
            ->values()
            ->all();
    }

    private function moduleActivity(string $role, User $user, CarbonInterface $start, CarbonInterface $end)
    {
        return $this->auditScope(AuditLog::query(), $user, $role)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('COALESCE(module, ?) as module_name, COUNT(*) as total', ['system'])
            ->groupBy('module_name')
            ->orderByDesc('total')
            ->limit(8)
            ->pluck('total', 'module_name');
    }

    private function storageUsage(): array
    {
        $bytes = File::exists(storage_path()) ? collect(File::allFiles(storage_path()))->sum(fn ($file) => $file->getSize()) : 0;
        $limitMb = (int) (Setting::where('group', 'storage')->where('key', 'demo_capacity_mb')->value('value') ?? 100);
        $limitBytes = max(1, $limitMb * 1024 * 1024);
        $threshold = (int) (Setting::where('group', 'storage')->where('key', 'warning_threshold_percent')->value('value') ?? 85);

        return [
            'storage_bytes' => $bytes,
            'demo_capacity_mb' => $limitMb,
            'usage_percent' => min(100, round(($bytes / $limitBytes) * 100, 2)),
            'threshold_percent' => $threshold,
        ];
    }

    private function activeNow(): int
    {
        return UserSession::whereNull('force_logged_out_at')
            ->where('last_activity_at', '>=', now()->subMinutes(5))
            ->distinct('user_id')
            ->count('user_id');
    }

    private function pageLoadEstimate(CarbonInterface $start, CarbonInterface $end): int
    {
        $activity = AuditLog::whereBetween('created_at', [$start, $end])->count();

        return min(999, 120 + (int) ceil($activity / 25));
    }

    private function suspiciousQuery(CarbonInterface $start, CarbonInterface $end): Builder
    {
        return AuditLog::query()
            ->whereBetween('created_at', [$start, $end])
            ->where(function (Builder $query) {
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
    }
}
