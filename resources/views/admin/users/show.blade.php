<x-app-layout>
    <x-slot name="header">
        <div class="flex items-start justify-between gap-4">
            <div>
                <x-breadcrumbs :items="['Admin Users' => route('admin.users.index'), $user->name => null]" />
                <h1 class="text-2xl font-semibold text-slate-950">{{ $user->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $user->email }}</p>
            </div>
            <a href="{{ route('admin.users.edit', $user) }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Edit user</a>
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-lg border border-slate-200 bg-white p-6 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-950">Account</h2>
                <x-status-badge :label="ucfirst($user->status)" :tone="$user->status === 'active' ? 'success' : ($user->status === 'locked' ? 'danger' : 'warning')" />
            </div>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Username</dt><dd class="font-medium text-slate-900">{{ $user->username ?? 'Not set' }}</dd></div>
                <div><dt class="text-slate-500">Phone</dt><dd class="font-medium text-slate-900">{{ $user->phone ?? 'Not set' }}</dd></div>
                <div><dt class="text-slate-500">MFA</dt><dd class="font-medium text-slate-900">{{ $user->requiresMfa() ? 'Required' : 'Optional' }}</dd></div>
                <div><dt class="text-slate-500">Failed logins</dt><dd class="font-medium text-slate-900">{{ $user->failed_login_count }}</dd></div>
            </dl>

            <div class="mt-6 flex flex-wrap gap-3">
                <button type="button" x-data x-on:click="$dispatch('open-modal', 'change-user-status')" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    {{ $user->status === 'active' ? 'Suspend' : 'Reactivate' }}
                </button>
                <form method="POST" action="{{ route('admin.users.password-reset', $user) }}">
                    @csrf
                    <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Send password setup</button>
                </form>
                <button type="button" x-data x-on:click="$dispatch('open-modal', 'force-logout-user')" class="rounded-md border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Force logout</button>
                <form method="POST" action="{{ route('admin.users.impersonate', $user) }}" onsubmit="return confirm('Start impersonating this user?')">
                    @csrf
                    <button class="rounded-md border border-amber-200 px-4 py-2 text-sm font-semibold text-amber-700 hover:bg-amber-50">Impersonate</button>
                </form>
            </div>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold text-slate-950">Roles</h2>
            <form method="POST" action="{{ route('admin.users.roles.update', $user) }}" class="mt-4 space-y-3">
                @csrf
                @method('PATCH')
                @foreach (\App\Models\Role::orderBy('name')->get() as $role)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" @checked($user->roles->contains($role))>
                        <span>{{ $role->name }}</span>
                    </label>
                @endforeach
                <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Update roles</button>
            </form>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-950">Login history</h2>
                <a href="{{ route('admin.users.sessions', $user) }}" class="text-sm font-medium text-emerald-700">View sessions</a>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($loginLogs as $log)
                    <div class="rounded-md border border-slate-200 p-3 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="font-medium text-slate-900">{{ ucfirst($log->status) }}</span>
                            <span class="text-slate-500">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="text-xs text-slate-500">{{ $log->ip_address }} / {{ $log->reason }}</div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No login history yet.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold text-slate-950">Recent sessions</h2>
            <div class="mt-4 space-y-3">
                @foreach ($user->userSessions->take(5) as $session)
                    <div class="rounded-md border border-slate-200 p-3 text-sm">
                        <div class="font-medium text-slate-900">{{ $session->ip_address ?? 'Unknown IP' }}</div>
                        <div class="truncate text-xs text-slate-500">{{ $session->user_agent }}</div>
                        <div class="mt-1 text-xs text-slate-500">{{ $session->force_logged_out_at ? 'Forced logout' : 'Active' }}</div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <x-audit-trail-panel :logs="$auditLogs" class="mt-6" />

    <x-confirm-modal name="change-user-status" title="Change user status" description="This changes login access for the selected user and requires your current password.">
        <form method="POST" action="{{ route('admin.users.status.update', $user) }}" class="space-y-4 text-left">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ $user->status === 'active' ? 'suspended' : 'active' }}">
            <div class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                {{ $user->name }} will be changed from {{ $user->status }} to {{ $user->status === 'active' ? 'suspended' : 'active' }}.
            </div>
            <label class="block text-sm font-medium text-slate-700">
                Current password
                <input type="password" name="current_password" required autocomplete="current-password" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            </label>
            <x-input-error :messages="$errors->get('current_password')" />
            <x-primary-button>Confirm status change</x-primary-button>
        </form>
    </x-confirm-modal>

    <x-confirm-modal name="force-logout-user" title="Force logout user" description="This marks active sessions for logout and requires your current password.">
        <form method="POST" action="{{ route('admin.users.force-logout', $user) }}" class="space-y-4 text-left">
            @csrf
            <div class="rounded-md border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900">
                Active/recent sessions shown on this page: {{ $user->userSessions->count() }}.
            </div>
            <label class="block text-sm font-medium text-slate-700">
                Current password
                <input type="password" name="current_password" required autocomplete="current-password" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            </label>
            <x-input-error :messages="$errors->get('current_password')" />
            <x-danger-button>Force logout</x-danger-button>
        </form>
    </x-confirm-modal>
</x-app-layout>
