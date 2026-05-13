@php
    $payload = $payload ?? [];
    $role = $payload['role'] ?? 'borrower';
    $filters = $payload['filters'] ?? ['period' => 'week', 'date_from' => now()->subDays(6)->toDateString(), 'date_to' => now()->toDateString()];
    $roleLabel = [
        'admin' => 'Admin dashboard',
        'staff' => 'Inventory operations dashboard',
        'borrower' => 'My borrowing dashboard',
        'auditor' => 'Monitoring dashboard',
    ][$role] ?? 'Dashboard';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="text-sm font-semibold uppercase text-emerald-700">EduStock monitoring</div>
                <h1 class="text-2xl font-bold text-slate-950">{{ $roleLabel }}</h1>
                <p class="mt-1 text-sm text-slate-600">Live operational snapshot for {{ $filters['date_from'] }} to {{ $filters['date_to'] }}.</p>
            </div>
            <form data-dashboard-filter-form class="flex flex-wrap items-end gap-2">
                <label class="text-xs font-semibold uppercase text-slate-500">
                    Range
                    <select name="period" class="mt-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach (['today' => 'Today', 'week' => 'Week', 'month' => 'Month', 'custom' => 'Custom'] as $value => $label)
                            <option value="{{ $value }}" @selected($filters['period'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold uppercase text-slate-500">
                    From
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                </label>
                <label class="text-xs font-semibold uppercase text-slate-500">
                    To
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                </label>
                <button type="button" data-dashboard-refresh class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800">Refresh</button>
            </form>
        </div>
    </x-slot>

    <div data-dashboard-root data-dashboard-url="{{ route('dashboard.data') }}" class="space-y-6">
        <script type="application/json" id="dashboard-payload">@json($payload)</script>

        <div data-dashboard-loading class="hidden rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">Refreshing dashboard data...</div>

        <section data-dashboard-cards class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach (($payload['cards'] ?? []) as $card)
                <a @if ($card['href']) href="{{ $card['href'] }}" @endif class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md" data-dashboard-card="{{ $card['key'] }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="text-sm font-medium text-slate-500">{{ $card['label'] }}</div>
                        <span class="h-2.5 w-2.5 rounded-full {{ $card['tone'] === 'danger' ? 'bg-rose-500' : ($card['tone'] === 'warning' ? 'bg-amber-500' : ($card['tone'] === 'success' ? 'bg-emerald-500' : 'bg-slate-400')) }}"></span>
                    </div>
                    <div class="mt-3 text-3xl font-bold tracking-normal text-slate-950" data-card-value>{{ $card['value'] }}</div>
                </a>
            @endforeach
        </section>

        <section class="grid gap-4 lg:grid-cols-5">
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-3">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-950">Borrowing trends</h2>
                    <x-status-badge label="Chart.js" tone="success" />
                </div>
                <div class="mt-4 h-72"><canvas data-dashboard-chart="borrow_trends"></canvas></div>
                <div data-dashboard-empty="borrow_trends" class="hidden py-12 text-center text-sm text-slate-500">No borrowing activity in this range.</div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                <h2 class="text-lg font-semibold text-slate-950">Inventory status</h2>
                <div class="mt-4 h-72"><canvas data-dashboard-chart="inventory_distribution"></canvas></div>
                <div data-dashboard-empty="inventory_distribution" class="hidden py-12 text-center text-sm text-slate-500">No inventory records yet.</div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-3">
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-950">User registrations</h2>
                <div class="mt-4 h-64"><canvas data-dashboard-chart="user_registrations"></canvas></div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-950">Low stock by category</h2>
                <div class="mt-4 h-64"><canvas data-dashboard-chart="low_stock_by_category"></canvas></div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-950">Feature activity</h2>
                <div class="mt-4 h-64"><canvas data-dashboard-chart="feature_activity"></canvas></div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-3">
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-950">Quick actions</h2>
                <div data-dashboard-actions class="mt-4 grid gap-2">
                    @forelse (($payload['quick_actions'] ?? []) as $action)
                        <a href="{{ $action['url'] }}" class="flex items-center justify-between rounded-md border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50">
                            <span>{{ $action['label'] }}</span>
                            <span class="text-xs text-slate-400">{{ $action['read_only'] ? 'View' : 'Open' }}</span>
                        </a>
                    @empty
                        <div class="rounded-md border border-dashed border-slate-300 px-3 py-6 text-center text-sm text-slate-500">No permitted quick actions.</div>
                    @endforelse
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                <h2 class="text-lg font-semibold text-slate-950">System health</h2>
                <dl data-dashboard-health class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach (($payload['health'] ?? []) as $key => $value)
                        @continue($key === 'generation_ms')
                        <div class="rounded-md border border-slate-200 p-3">
                            <dt class="text-xs font-semibold uppercase text-slate-500">{{ str_replace('_', ' ', $key) }}</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900">
                                @if (is_array($value))
                                    {{ $value['label'] ?? (($value['usage_percent'] ?? '0').'%') }}
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        <section class="space-y-4">
            <form>
                <x-table-controls>
                    <x-slot name="filters">
                        <label class="text-sm font-medium text-slate-700">
                            Sort
                            <select class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option>Newest first</option>
                                <option>Oldest first</option>
                            </select>
                        </label>
                    </x-slot>
                    <x-slot name="columns">
                        <label class="flex items-center gap-2"><input type="checkbox" checked class="rounded border-slate-300 text-emerald-600"> Audit feed</label>
                        <label class="mt-2 flex items-center gap-2"><input type="checkbox" checked class="rounded border-slate-300 text-emerald-600"> Borrow feed</label>
                        <label class="mt-2 flex items-center gap-2"><input type="checkbox" checked class="rounded border-slate-300 text-emerald-600"> Stock feed</label>
                    </x-slot>
                </x-table-controls>
            </form>

            <div class="grid gap-4 lg:grid-cols-3" data-dashboard-activities>
                @foreach (['audit_logs' => 'Latest audit logs', 'borrow_requests' => 'Borrowing activity', 'stock_movements' => 'Stock movements'] as $key => $title)
                    <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm" data-activity-list="{{ $key }}">
                        <h2 class="text-lg font-semibold text-slate-950">{{ $title }}</h2>
                        <div class="mt-4 space-y-3">
                            @forelse (($payload['activities'][$key] ?? []) as $activity)
                                <div class="rounded-md border border-slate-200 p-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="truncate text-sm font-semibold text-slate-900">{{ $activity['label'] }}</div>
                                            <div class="mt-1 truncate text-xs text-slate-500">{{ $activity['meta'] }}</div>
                                        </div>
                                        <div class="shrink-0 text-xs text-slate-400">{{ $activity['time'] }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-md border border-dashed border-slate-300 px-3 py-6 text-center text-sm text-slate-500">No activity yet.</div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</x-app-layout>
