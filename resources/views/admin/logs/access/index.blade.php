<x-app-layout>
    <x-slot name="header"><h1 class="text-2xl font-semibold text-slate-950">Access Logs</h1></x-slot>
    @include('admin.logs.partials.nav')
    @include('admin.logs.partials.filters', ['users' => $users, 'exportRoute' => 'admin.access-logs.export'])
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-4 py-3">Time</th><th class="px-4 py-3">User</th><th class="px-4 py-3">Route</th><th class="px-4 py-3">Module</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">IP</th></tr></thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($logs as $log)
                    <tr><td class="px-4 py-3">{{ $log->created_at->format('Y-m-d H:i') }}</td><td class="px-4 py-3">{{ $log->user?->email }}</td><td class="px-4 py-3">{{ $log->route_name }}</td><td class="px-4 py-3">{{ $log->module }}</td><td class="px-4 py-3"><x-status-badge :label="$log->status_code" :tone="$log->status_code >= 400 ? 'danger' : 'success'" /></td><td class="px-4 py-3">{{ $log->ip_address }}</td></tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No access logs match the filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-app-layout>
