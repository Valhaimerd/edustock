<form method="GET" class="mb-4 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-4">
    <x-text-input name="search" value="{{ request('search') }}" placeholder="Search logs" />
    <select name="user_id" class="rounded-md border-slate-300 text-sm">
        <option value="">All users</option>
        @foreach ($users as $user)
            <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
        @endforeach
    </select>
    <x-text-input name="module" value="{{ request('module') }}" placeholder="Module" />
    <x-text-input name="action" value="{{ request('action') }}" placeholder="Action/status" />
    <select name="severity" class="rounded-md border-slate-300 text-sm">
        <option value="">All severities</option>
        @foreach (['info', 'warning', 'critical'] as $severity)
            <option value="{{ $severity }}" @selected(request('severity') === $severity)>{{ ucfirst($severity) }}</option>
        @endforeach
    </select>
    <select name="archived" class="rounded-md border-slate-300 text-sm">
        <option value="no" @selected(request('archived', 'no') === 'no')>Active logs</option>
        <option value="yes" @selected(request('archived') === 'yes')>Archived logs</option>
        <option value="all" @selected(request('archived') === 'all')>All logs</option>
    </select>
    <x-text-input name="date_from" type="date" value="{{ request('date_from') }}" />
    <x-text-input name="date_to" type="date" value="{{ request('date_to') }}" />
    <select name="per_page" class="rounded-md border-slate-300 text-sm">
        @foreach ([10, 25, 50, 100] as $size)
            <option value="{{ $size }}" @selected((int) request('per_page', 10) === $size)>{{ $size }} rows</option>
        @endforeach
    </select>
    <div class="flex gap-2">
        <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Apply</button>
        <a href="{{ route($exportRoute, request()->query()) }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Export CSV</a>
    </div>
</form>
