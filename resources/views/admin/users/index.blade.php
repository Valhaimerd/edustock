<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <x-breadcrumbs :items="['Admin Users' => null]" />
                <h1 class="text-2xl font-semibold text-slate-950">Admin User Management</h1>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.users.export', request()->query()) }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Export CSV</a>
                <a href="{{ route('admin.users.import.template') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Import template</a>
                <a href="{{ route('admin.users.create') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Create user</a>
            </div>
        </div>
    </x-slot>

    <form method="GET" class="mb-4 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-5">
        <x-text-input name="search" value="{{ request('search') }}" placeholder="Search name, email, username" />
        <x-text-input name="name_search" value="{{ request('name_search') }}" placeholder="Name only" />
        <x-text-input name="email_search" value="{{ request('email_search') }}" placeholder="Email only" />
        <select name="status" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <option value="">All statuses</option>
            @foreach (['active', 'inactive', 'suspended', 'locked'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filter</button>
    </form>

    <section class="mb-4 rounded-lg border border-slate-200 bg-white p-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <form method="POST" action="{{ route('admin.users.import.preview') }}" enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <label class="text-sm font-medium text-slate-700">
                    User CSV import
                    <input type="file" name="file" accept=".csv,text/csv" required class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:rounded-md file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-emerald-700">
                </label>
                <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Preview import</button>
            </form>
            @if ($importPreview)
                <form method="POST" action="{{ route('admin.users.import.commit') }}">
                    @csrf
                    <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Commit {{ $importPreview['valid_count'] }} valid rows</button>
                </form>
            @endif
        </div>
        @if ($importPreview)
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500"><tr><th class="px-3 py-2">Line</th><th class="px-3 py-2">Name</th><th class="px-3 py-2">Email</th><th class="px-3 py-2">Roles</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Errors</th></tr></thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach (array_slice($importPreview['rows'], 0, 8) as $row)
                            <tr>
                                <td class="px-3 py-2">{{ $row['line'] }}</td>
                                <td class="px-3 py-2">{{ $row['data']['name'] }}</td>
                                <td class="px-3 py-2">{{ $row['data']['email'] }}</td>
                                <td class="px-3 py-2">{{ $row['data']['roles'] }}</td>
                                <td class="px-3 py-2">{{ $row['data']['status'] }}</td>
                                <td class="px-3 py-2">{{ $row['errors'] ? implode(' | ', $row['errors']) : 'Ready' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm" data-column-table="users">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3" data-column="user">User</th>
                    <th class="px-4 py-3" data-column="roles">Roles</th>
                    <th class="px-4 py-3" data-column="status">Status</th>
                    <th class="px-4 py-3" data-column="last_login">Last login</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-4 py-3" data-column="user">
                            <div class="font-medium text-slate-950">{{ $user->name }}</div>
                            <div class="text-xs text-slate-500">{{ $user->email }} @if($user->username) / {{ $user->username }} @endif</div>
                        </td>
                        <td class="px-4 py-3 text-slate-600" data-column="roles">{{ $user->roles->pluck('name')->join(', ') }}</td>
                        <td class="px-4 py-3" data-column="status">
                            <x-status-badge :label="ucfirst($user->status)" :tone="$user->status === 'active' ? 'success' : ($user->status === 'locked' ? 'danger' : 'warning')" />
                        </td>
                        <td class="px-4 py-3 text-slate-600" data-column="last_login">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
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

    @if ($importBatches->isNotEmpty())
        <section class="mt-4 rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="text-sm font-semibold uppercase text-slate-500">Recent user imports</h2>
            <div class="mt-3 grid gap-2">
                @foreach ($importBatches as $batch)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-slate-200 px-3 py-2 text-sm">
                        <span>{{ $batch->file_name }} / {{ $batch->success_count }} success / {{ $batch->failure_count }} failed</span>
                        @if ($batch->error_report_path)
                            <a href="{{ route('admin.users.import.errors', $batch) }}" class="font-semibold text-emerald-700">Download errors</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-app-layout>
