<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase text-emerald-700">System Controls</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950">Backup Management</h1>
            </div>
            <form method="POST" action="{{ route('admin.backups.verify') }}">
                @csrf
                <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Verify backups</button>
            </form>
        </div>
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-3">
        @foreach (['database' => 'Database backup', 'files' => 'File uploads backup', 'full' => 'Full system backup'] as $type => $label)
            <form method="POST" action="{{ route('admin.backups.store') }}" class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">
                <h2 class="text-base font-semibold text-slate-950">{{ $label }}</h2>
                <p class="mt-2 text-sm text-slate-600">
                    @if ($type === 'database')
                        Uses PostgreSQL pg_dump when available.
                    @elseif ($type === 'files')
                        Archives uploaded files from protected/public storage.
                    @else
                        Combines a PostgreSQL dump and uploaded files.
                    @endif
                </p>
                <button class="mt-4 rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Run now</button>
            </form>
        @endforeach
    </div>

    <div class="mt-6 rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-950">Backup History</h2>
            <p class="mt-1 text-sm text-slate-600">Schedules: database weekly Monday 2:00 AM, files weekly Sunday 2:00 AM, full system monthly.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Retention</th>
                        <th class="px-4 py-3">Destination</th>
                        <th class="px-4 py-3">Size</th>
                        <th class="px-4 py-3">Checksum</th>
                        <th class="px-4 py-3">Triggered by</th>
                        <th class="px-4 py-3">Started</th>
                        <th class="px-4 py-3">Completed</th>
                        <th class="px-4 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($backups as $backup)
                        <tr class="align-top">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ ucfirst($backup->backup_type) }}</td>
                            <td class="px-4 py-3"><x-status-badge :label="ucfirst($backup->status)" :tone="$backup->status === 'success' ? 'success' : ($backup->status === 'failed' ? 'danger' : 'warning')" /></td>
                            <td class="px-4 py-3">{{ ucfirst($backup->retention_state) }}</td>
                            <td class="px-4 py-3">{{ $backup->destination ?? 'local protected storage' }}</td>
                            <td class="px-4 py-3">{{ $backup->file_size ? number_format($backup->file_size / 1024, 1).' KB' : '-' }}</td>
                            <td class="max-w-xs truncate px-4 py-3 font-mono text-xs">{{ $backup->checksum_sha256 ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $backup->triggeredBy?->name ?? 'System' }}</td>
                            <td class="px-4 py-3">{{ $backup->started_at?->format('Y-m-d H:i') ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $backup->completed_at?->format('Y-m-d H:i') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @if ($backup->file_path && $backup->status === 'success')
                                    <a class="font-semibold text-emerald-700" href="{{ route('admin.backups.download', $backup) }}">Download</a>
                                @else
                                    <span class="text-slate-400">Unavailable</span>
                                @endif
                                @if ($backup->error_message)
                                    <p class="mt-1 max-w-xs text-xs text-rose-700">{{ $backup->error_message }}</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-4 py-8 text-center text-slate-500">No backup records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-5 py-4">{{ $backups->links() }}</div>
    </div>
</x-app-layout>
