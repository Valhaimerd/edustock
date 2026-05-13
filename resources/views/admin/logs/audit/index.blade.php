<x-app-layout>
    <x-slot name="header"><h1 class="text-2xl font-semibold text-slate-950">Audit Logs</h1></x-slot>
    @include('admin.logs.partials.nav')
    @include('admin.logs.partials.filters', ['users' => $users, 'exportRoute' => 'admin.audit-logs.export'])
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.audit-logs.index', array_merge(request()->except('page'), ['suspicious' => 1])) }}" class="rounded-md border border-amber-300 px-3 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-50">Suspicious only</a>
        @if (request()->boolean('suspicious'))
            <x-status-badge label="Suspicious activity filter active" tone="warning" />
            <a href="{{ route('admin.audit-logs.index', request()->except(['suspicious', 'page'])) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">Clear suspicious filter</a>
        @endif
    </div>
    <form method="GET" class="mb-4 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-4" data-enhanced-form>
        @foreach (request()->except(['module_search', 'action_search', 'actor_search', 'page']) as $key => $value)
            @if (is_scalar($value))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
        <x-text-input name="module_search" value="{{ request('module_search') }}" placeholder="Module only" />
        <x-text-input name="action_search" value="{{ request('action_search') }}" placeholder="Action only" />
        <x-text-input name="actor_search" value="{{ request('actor_search') }}" placeholder="Actor only" />
        <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Column search</button>
    </form>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm" data-column-table="audit">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-4 py-3" data-column="time">Time</th><th class="px-4 py-3" data-column="user">User</th><th class="px-4 py-3" data-column="module">Module</th><th class="px-4 py-3" data-column="action">Action</th><th class="px-4 py-3" data-column="severity">Severity</th><th class="px-4 py-3" data-column="ip">IP</th><th class="px-4 py-3 text-right">Detail</th></tr></thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($logs as $log)
                    @php $tone = $log->severity === 'critical' ? 'danger' : ($log->severity === 'warning' ? 'warning' : 'neutral'); @endphp
                    <tr>
                        <td class="px-4 py-3" data-column="time">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3" data-column="user">{{ $log->user?->email ?? 'System' }}</td>
                        <td class="px-4 py-3" data-column="module">{{ $log->module }}</td>
                        <td class="px-4 py-3" data-column="action">{{ $log->action }}</td>
                        <td class="px-4 py-3" data-column="severity"><x-status-badge :label="ucfirst($log->severity)" :tone="$tone" /></td>
                        <td class="px-4 py-3" data-column="ip">{{ $log->ip_address }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('admin.audit-logs.show', $log) }}" class="font-medium text-emerald-700">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No audit logs match the filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-app-layout>
