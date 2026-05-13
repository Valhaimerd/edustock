<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Admin Users' => route('admin.users.index'), $user->name => route('admin.users.show', $user), 'Sessions' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">User Sessions</h1>
    </x-slot>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">IP</th>
                    <th class="px-4 py-3">User agent</th>
                    <th class="px-4 py-3">Last activity</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($sessions as $session)
                    <tr>
                        <td class="px-4 py-3">{{ $session->ip_address }}</td>
                        <td class="max-w-md truncate px-4 py-3">{{ $session->user_agent }}</td>
                        <td class="px-4 py-3">{{ $session->last_activity_at?->diffForHumans() }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :label="$session->force_logged_out_at ? 'Forced out' : 'Active'" :tone="$session->force_logged_out_at ? 'danger' : 'success'" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $sessions->links() }}</div>
</x-app-layout>
