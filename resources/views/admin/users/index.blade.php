<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <x-breadcrumbs :items="['Admin Users' => null]" />
                <h1 class="text-2xl font-semibold text-slate-950">Admin User Management</h1>
            </div>
            <a href="{{ route('admin.users.create') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Create user</a>
        </div>
    </x-slot>

    <form method="GET" class="mb-4 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-3">
        <x-text-input name="search" value="{{ request('search') }}" placeholder="Search name, email, username" />
        <select name="status" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <option value="">All statuses</option>
            @foreach (['active', 'inactive', 'suspended', 'locked'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filter</button>
    </form>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Roles</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Last login</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-950">{{ $user->name }}</div>
                            <div class="text-xs text-slate-500">{{ $user->email }} @if($user->username) / {{ $user->username }} @endif</div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $user->roles->pluck('name')->join(', ') }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :label="ucfirst($user->status)" :tone="$user->status === 'active' ? 'success' : ($user->status === 'locked' ? 'danger' : 'warning')" />
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.users.show', $user) }}" class="font-medium text-emerald-700 hover:text-emerald-800">View</a>
                            <span class="mx-2 text-slate-300">|</span>
                            <a href="{{ route('admin.users.edit', $user) }}" class="font-medium text-emerald-700 hover:text-emerald-800">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</x-app-layout>
