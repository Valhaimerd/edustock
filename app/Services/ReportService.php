<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\LoginLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return array<string, array{label: string, description: string}>
     */
    public function reportTypes(): array
    {
        return [
            'user_activity' => [
                'label' => 'User Activity Report',
                'description' => 'Authentication, access, and audit activity by user, role, action, and date range.',
            ],
            'transaction_summary' => [
                'label' => 'Transaction Summary Report',
                'description' => 'Borrowing transaction counts by period, category, status, and borrower.',
            ],
            'audit_trail' => [
                'label' => 'Audit Trail Report',
                'description' => 'Detailed system audit records with actor, module, action, severity, and timestamp.',
            ],
            'system_usage' => [
                'label' => 'System Usage Statistics',
                'description' => 'Page visits, login outcomes, and module usage for operational review.',
            ],
            'inventory_summary' => [
                'label' => 'Inventory Summary',
                'description' => 'Current inventory quantities, conditions, locations, categories, and status.',
            ],
            'borrowing_summary' => [
                'label' => 'Borrowing Summary',
                'description' => 'Borrow request lifecycle details including borrower, dates, status, and item counts.',
            ],
        ];
    }

    public function assertValidType(string $type): void
    {
        abort_unless(array_key_exists($type, $this->reportTypes()), 404);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(string $type, array $filters): array
    {
        $this->assertValidType($type);

        return match ($type) {
            'user_activity' => $this->userActivity($filters),
            'transaction_summary' => $this->transactionSummary($filters),
            'audit_trail' => $this->auditTrail($filters),
            'system_usage' => $this->systemUsage($filters),
            'inventory_summary' => $this->inventorySummary($filters),
            'borrowing_summary' => $this->borrowingSummary($filters),
        };
    }

    public function supportedFoundationOutputs(): array
    {
        return ['pdf-package-installed', 'excel-package-installed', 'csv-planned'];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    public function cleanFilters(array $filters): array
    {
        return collect($filters)
            ->only(['date_from', 'date_to', 'user_id', 'role_id', 'module', 'action', 'category_id', 'status', 'item_id', 'borrower_id'])
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->map(fn ($value) => is_scalar($value) ? (string) $value : '')
            ->filter()
            ->all();
    }

    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function csvString(array $headings, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, $headings);
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv ?: '';
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function userActivity(array $filters): array
    {
        $query = AuditLog::query()
            ->with('user.roles')
            ->when($filters['user_id'] ?? null, fn (Builder $query, $id) => $query->where('user_id', $id))
            ->when($filters['role_id'] ?? null, fn (Builder $query, $id) => $query->whereHas('user.roles', fn (Builder $query) => $query->whereKey($id)))
            ->when($filters['module'] ?? null, fn (Builder $query, $module) => $query->where('module', $module))
            ->when($filters['action'] ?? null, fn (Builder $query, $action) => $query->where('action', $action));
        $this->dateRange($query, $filters, 'created_at');

        $logs = $query->latest()->limit(500)->get();

        return $this->payload('user_activity', ['User', 'Roles', 'Module', 'Action', 'Severity', 'Timestamp'], $logs->map(fn (AuditLog $log) => [
            $log->user?->name ?? 'System',
            $log->user?->roles->pluck('name')->join(', ') ?: '-',
            $log->module,
            $log->action,
            $log->severity,
            $log->created_at?->format('Y-m-d H:i'),
        ]), $filters, [
            'Total activity records' => $logs->count(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function transactionSummary(array $filters): array
    {
        $query = BorrowRequest::query()
            ->with(['borrower', 'items.item.category'])
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['borrower_id'] ?? null, fn (Builder $query, $id) => $query->where('borrower_id', $id))
            ->when($filters['category_id'] ?? null, fn (Builder $query, $id) => $query->whereHas('items.item', fn (Builder $query) => $query->where('category_id', $id)));
        $this->dateRange($query, $filters, 'requested_at');

        $requests = $query->latest('requested_at')->limit(500)->get();

        return $this->payload('transaction_summary', ['Period', 'Status', 'Category', 'Requests', 'Quantity Requested'], $requests
            ->groupBy(fn (BorrowRequest $request) => $request->requested_at?->format('Y-m') ?: 'Unknown')
            ->flatMap(fn (Collection $group, string $period) => $group
                ->groupBy('status')
                ->map(function (Collection $statusGroup, string $status) use ($period) {
                    $categories = $statusGroup->flatMap->items->map(fn ($line) => $line->item?->category?->name)->filter()->unique()->join(', ') ?: 'Mixed/None';
                    $quantity = $statusGroup->flatMap->items->sum('quantity_requested');

                    return [$period, $status, $categories, $statusGroup->count(), $quantity];
                })->values())
            ->values(), $filters, [
                'Total requests' => $requests->count(),
                'Total requested quantity' => $requests->flatMap->items->sum('quantity_requested'),
            ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function auditTrail(array $filters): array
    {
        $query = AuditLog::query()
            ->with('user')
            ->when($filters['user_id'] ?? null, fn (Builder $query, $id) => $query->where('user_id', $id))
            ->when($filters['module'] ?? null, fn (Builder $query, $module) => $query->where('module', $module))
            ->when($filters['action'] ?? null, fn (Builder $query, $action) => $query->where('action', $action));
        $this->dateRange($query, $filters, 'created_at');

        $logs = $query->latest()->limit(500)->get();

        return $this->payload('audit_trail', ['ID', 'Actor', 'Module', 'Action', 'Old Values', 'New Values', 'Timestamp'], $logs->map(fn (AuditLog $log) => [
            $log->id,
            $log->user?->name ?? 'System',
            $log->module,
            $log->action,
            json_encode($log->old_values_json ?? [], JSON_UNESCAPED_SLASHES),
            json_encode($log->new_values_json ?? [], JSON_UNESCAPED_SLASHES),
            $log->created_at?->format('Y-m-d H:i'),
        ]), $filters, [
            'Total audit records' => $logs->count(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function systemUsage(array $filters): array
    {
        $accessQuery = AccessLog::query();
        $loginQuery = LoginLog::query();
        $this->dateRange($accessQuery, $filters, 'created_at');
        $this->dateRange($loginQuery, $filters, 'created_at');

        $accessRows = $accessQuery->get()
            ->groupBy(fn (AccessLog $log) => $log->module ?: $log->route_name ?: 'unknown')
            ->map(fn (Collection $logs, string $module) => [$module, 'page_visit', $logs->count()]);

        $loginRows = $loginQuery->get()
            ->groupBy('status')
            ->map(fn (Collection $logs, string $status) => ['authentication', $status, $logs->count()]);

        $rows = $accessRows->merge($loginRows)->values();

        return $this->payload('system_usage', ['Module', 'Metric', 'Total'], $rows, $filters, [
            'Total access records' => $accessRows->sum(fn ($row) => $row[2]),
            'Total login records' => $loginRows->sum(fn ($row) => $row[2]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function inventorySummary(array $filters): array
    {
        $query = Item::query()
            ->with(['category', 'location'])
            ->when($filters['category_id'] ?? null, fn (Builder $query, $id) => $query->where('category_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('availability_status', $status))
            ->when($filters['item_id'] ?? null, fn (Builder $query, $id) => $query->whereKey($id));
        $this->dateRange($query, $filters, 'created_at');

        $items = $query->orderBy('asset_code')->limit(500)->get();

        return $this->payload('inventory_summary', ['Asset Code', 'Item', 'Category', 'Location', 'Available', 'Total', 'Condition', 'Availability'], $items->map(fn (Item $item) => [
            $item->asset_code,
            $item->name,
            $item->category?->name,
            $item->location?->name,
            $item->quantity_available,
            $item->quantity_total,
            $item->condition_status,
            $item->availability_status,
        ]), $filters, [
            'Items' => $items->count(),
            'Available quantity' => $items->sum('quantity_available'),
            'Total quantity' => $items->sum('quantity_total'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function borrowingSummary(array $filters): array
    {
        $query = BorrowRequest::query()
            ->with(['borrower', 'approver', 'items.item'])
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['borrower_id'] ?? null, fn (Builder $query, $id) => $query->where('borrower_id', $id))
            ->when($filters['item_id'] ?? null, fn (Builder $query, $id) => $query->whereHas('items', fn (Builder $query) => $query->where('item_id', $id)));
        $this->dateRange($query, $filters, 'requested_at');

        $requests = $query->latest('requested_at')->limit(500)->get();

        return $this->payload('borrowing_summary', ['Request No', 'Borrower', 'Status', 'Requested', 'Due', 'Approver', 'Items', 'Quantity'], $requests->map(fn (BorrowRequest $request) => [
            $request->request_no,
            $request->borrower?->name,
            $request->status,
            $request->requested_at?->format('Y-m-d'),
            $request->due_date?->format('Y-m-d'),
            $request->approver?->name ?? '-',
            $request->items->map(fn ($line) => $line->item?->name)->filter()->join(', '),
            $request->items->sum('quantity_requested'),
        ]), $filters, [
            'Requests' => $requests->count(),
            'Requested quantity' => $requests->flatMap->items->sum('quantity_requested'),
        ]);
    }

    /**
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @param  array<string, mixed>  $filters
     */
    private function dateRange(Builder $query, array $filters, string $column): void
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate($column, '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate($column, '<=', $filters['date_to']);
        }
    }

    /**
     * @param  Collection<int, array<int, mixed>>  $rows
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    private function payload(string $type, array $headings, Collection $rows, array $filters, array $summary): array
    {
        $types = $this->reportTypes();

        return [
            'type' => $type,
            'title' => $types[$type]['label'],
            'description' => $types[$type]['description'],
            'filters' => $this->cleanFilters($filters),
            'headings' => $headings,
            'rows' => $rows->values()->all(),
            'summary' => $summary,
            'generated_at' => now(),
            'filter_options' => [
                'users' => User::orderBy('name')->get(['id', 'name']),
                'roles' => Role::orderBy('name')->get(['id', 'name']),
                'categories' => Category::orderBy('name')->get(['id', 'name']),
                'items' => Item::orderBy('name')->get(['id', 'name', 'asset_code']),
                'statuses' => BorrowRequest::STATUSES,
                'modules' => AuditLog::query()->select('module')->distinct()->orderBy('module')->pluck('module')->filter()->values(),
                'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action')->filter()->values(),
            ],
        ];
    }
}
